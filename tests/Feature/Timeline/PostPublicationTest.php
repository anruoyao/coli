<?php

namespace Tests\Feature\Timeline;

use App\Events\User\Timeline\PostCreatedEvent;
use App\Enums\Post\PostStatus;
use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Jobs\User\Translation\PreparePostTranslations;
use App\Models\Post;
use App\Models\User;
use App\Notifications\System\Moderation\PostPublicationRejectedNotification;
use App\Services\Censor\ForbiddenWordIndexStore;
use App\Services\Censor\ForbiddenWordMatcher;
use App\Services\Post\ScheduledPostPublisher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\UsesForbiddenWordArtifacts;
use Tests\TestCase;

class PostPublicationTest extends TestCase
{
    use DatabaseTransactions, UsesForbiddenWordArtifacts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateForbiddenWordArtifacts();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Event::fake([PostCreatedEvent::class]);
        Queue::fake([PreparePostTranslations::class]);
        Notification::fake();
    }

    public function test_invalid_poll_publication_keeps_the_draft_and_successful_publication_updates_counters(): void
    {
        $author = $this->makeUser();
        $draft = Post::create(['user_id' => $author->id, 'type' => 'poll', 'status' => 'draft', 'content' => 'Original draft']);
        $poll = $draft->poll()->create([
            'choices' => [['choice_text' => 'Original A'], ['choice_text' => 'Original B']],
            'votes' => [],
            'metadata' => [],
        ]);
        $quote = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Quoted post']);
        $this->actingAs($author, 'sanctum');
        $this->postJson('/api/post/editor/create', [
            'content' => 'Updated poll', 'quoted_post_id' => $quote->id,
            'poll_options' => [['choice_text' => 'Updated A']],
        ])->assertUnprocessable();
        $this->assertSame('draft', $draft->refresh()->status->value);
        $this->assertSame('Original draft', $draft->content);
        $this->assertSame('Original A', $poll->refresh()->choices[0]['choice_text']);
        $this->assertSame(0, $quote->refresh()->quotes_count);
        $this->assertSame(0, $author->refresh()->publications_count);
        Event::assertNotDispatched(PostCreatedEvent::class);
        $this->postJson('/api/post/editor/create', [
            'content' => 'Published poll', 'quoted_post_id' => $quote->id,
            'poll_options' => [['choice_text' => 'Published A'], ['choice_text' => 'Published B']],
        ])->assertOk()->assertJsonPath('data.id', $draft->id);
        $this->assertSame('active', $draft->refresh()->status->value);
        $this->assertSame('Published A', $poll->refresh()->choices[0]['choice_text']);
        $this->assertSame(1, $quote->refresh()->quotes_count);
        $this->assertSame(1, $author->refresh()->publications_count);
        Event::assertDispatchedTimes(PostCreatedEvent::class, 1);
    }

    public function test_blocked_post_creation_returns_generic_422_without_side_effects(): void
    {
        $author = $this->makeUser();
        $quotedPost = Post::create([
            'user_id' => $this->makeUser()->id,
            'type' => 'text',
            'status' => 'active',
            'content' => 'Safe quoted content',
        ]);
        $this->prepareForbiddenWords(['blockedphrase']);

        $this->actingAs($author, 'sanctum')
            ->postJson('/api/post/editor/create', [
                'content' => 'contains blockedphrase here',
                'quoted_post_id' => $quotedPost->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.content.0', __('api/editor.forbidden_word_blocked'))
            ->assertDontSee('blockedphrase');

        $this->assertSame(0, Post::where('user_id', $author->id)->count());
        $this->assertSame(0, $author->refresh()->publications_count);
        $this->assertSame(0, $quotedPost->refresh()->quotes_count);
        Event::assertNotDispatched(PostCreatedEvent::class);
    }

    public function test_poll_choice_is_checked_and_blocked_change_rolls_back(): void
    {
        $author = $this->makeUser();
        $draft = Post::create([
            'user_id' => $author->id,
            'type' => 'poll',
            'status' => 'draft',
            'content' => 'Original poll text',
        ]);
        $poll = $draft->poll()->create([
            'choices' => [['choice_text' => 'Old choice A'], ['choice_text' => 'Old choice B']],
            'votes' => [],
            'metadata' => [],
        ]);
        $this->prepareForbiddenWords(['blockedphrase']);

        $this->actingAs($author, 'sanctum')
            ->postJson('/api/post/editor/create', [
                'content' => 'Safe poll body',
                'poll_options' => [
                    ['choice_text' => 'blockedphrase in option'],
                    ['choice_text' => 'Safe option'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.content.0', __('api/editor.forbidden_word_blocked'));

        $this->assertSame('draft', $draft->refresh()->status->value);
        $this->assertSame('Original poll text', $draft->content);
        $this->assertSame('Old choice A', $poll->refresh()->choices[0]['choice_text']);
        $this->assertSame(0, $author->refresh()->publications_count);
        Event::assertNotDispatched(PostCreatedEvent::class);
    }

    public function test_active_post_edit_with_blocked_text_preserves_original_content(): void
    {
        $author = $this->makeUser();
        $post = Post::create([
            'user_id' => $author->id,
            'type' => 'text',
            'status' => 'active',
            'content' => 'Original safe content',
        ]);
        $this->prepareForbiddenWords(['blockedphrase']);

        $this->actingAs($author, 'sanctum')
            ->patchJson('/api/post/editor/'.$post->id, ['content' => 'Edit with blockedphrase'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.content.0', __('api/editor.forbidden_word_blocked'));

        $this->assertSame('Original safe content', $post->refresh()->content);
    }

    public function test_unavailable_publication_index_returns_api_503_without_saving_post(): void
    {
        $author = $this->makeUser();
        $this->prepareUnavailableForbiddenWordIndex();

        $this->actingAs($author, 'sanctum')
            ->postJson('/api/post/editor/create', ['content' => 'A safe message'])
            ->assertStatus(503)
            ->assertJsonPath('message', __('api/editor.forbidden_word_index_unavailable'));

        $this->assertSame(0, Post::where('user_id', $author->id)->count());
        $this->assertSame(0, $author->refresh()->publications_count);
        Event::assertNotDispatched(PostCreatedEvent::class);
    }

    public function test_observe_mode_does_not_block_when_the_index_is_pending(): void
    {
        $author = $this->makeUser();
        config(['moderation.forbidden_words.cache_store' => 'array']);
        Cache::store('array')->flush();
        Cache::store('array')->forever('moderation:forbidden:state', [
            'status' => 'pending',
            'version' => 12,
            'enabled' => true,
            'mode' => 'observe',
            'settings_pending' => false,
        ]);
        ForbiddenWordIndexStore::clearLocalCache();

        $this->actingAs($author, 'sanctum')
            ->postJson('/api/post/editor/create', ['content' => 'An observation-only publication'])
            ->assertOk();

        $this->assertSame(1, Post::where('user_id', $author->id)->count());
    }

    public function test_missing_and_corrupt_artifacts_fail_closed_in_block_and_fail_open_in_observe(): void
    {
        $cases = [
            ['block', null, 503],
            ['observe', null, 200],
            ['block', 'corrupt', 503],
            ['observe', 'corrupt', 200],
        ];

        foreach ($cases as [$mode, $damage, $expectedStatus]) {
            $author = $this->makeUser();
            config(['moderation.forbidden_words.cache_store' => 'array']);
            $cache = Cache::store('array');
            $cache->flush();
            $version = 9100;
            $snapshot = ForbiddenWordMatcher::fromRules([['id' => 1, 'word' => 'blockedphrase']])->toSnapshot();
            $artifact = $this->packForbiddenWordSnapshot($snapshot, $version);
            $path = $this->forbiddenWordArtifactPath($artifact);
            if ($damage === 'corrupt') {
                $this->assertSame($artifact['bytes'], file_put_contents($path, str_repeat('x', $artifact['bytes'])));
            } else {
                $this->assertTrue(unlink($path));
            }
            $cache->forever('moderation:forbidden:state', [
                'status' => 'ready',
                'version' => $version,
                'enabled' => true,
                'mode' => $mode,
                'settings_pending' => false,
                'artifact' => $artifact,
            ]);
            $cache->forever('moderation:forbidden:snapshot:'.$version, $snapshot);
            ForbiddenWordIndexStore::clearLocalCache();

            $this->actingAs($author, 'sanctum')
                ->postJson('/api/post/editor/create', ['content' => 'A benign message'])
                ->assertStatus($expectedStatus);

            $this->assertSame(
                $expectedStatus === 200 ? 1 : 0,
                Post::where('user_id', $author->id)->count(),
            );
        }
    }

    public function test_scheduled_poll_choice_manual_publish_rejects_and_due_publish_returns_it_to_draft(): void
    {
        $author = $this->makeUser();
        $manualPost = Post::create([
            'user_id' => $author->id,
            'type' => 'poll',
            'status' => 'scheduled',
            'content' => 'Safe manual poll body',
            'scheduled_at' => now()->addHour(),
        ]);
        $manualPost->poll()->create([
            'choices' => [['choice_text' => 'blockedphrase manual choice'], ['choice_text' => 'Safe choice']],
            'votes' => [],
            'metadata' => [],
        ]);
        $duePost = Post::create([
            'user_id' => $author->id,
            'type' => 'poll',
            'status' => 'scheduled',
            'content' => 'Safe due poll body',
            'scheduled_at' => now()->subMinute(),
        ]);
        $duePost->poll()->create([
            'choices' => [['choice_text' => 'blockedphrase due choice'], ['choice_text' => 'Safe choice']],
            'votes' => [],
            'metadata' => [],
        ]);
        $this->prepareForbiddenWords(['blockedphrase']);
        $publisher = app(ScheduledPostPublisher::class);

        try {
            $publisher->publish($manualPost);
            $this->fail('Manual publication should reject blocked content.');
        } catch (ValidationException $exception) {
            $this->assertSame(__('api/editor.forbidden_word_blocked'), $exception->errors()['content'][0]);
        }

        $this->assertSame(PostStatus::SCHEDULED, $manualPost->refresh()->status);
        $this->assertNotNull($manualPost->scheduled_at);
        $this->assertNull($publisher->publish($duePost->id, dueOnly: true));
        $this->assertSame(PostStatus::DRAFT, $duePost->refresh()->status);
        $this->assertNull($duePost->scheduled_at);
        $this->assertNull($duePost->published_at);
        $this->assertSame(0, $author->refresh()->publications_count);
        Event::assertNotDispatched(PostCreatedEvent::class);
        $this->assertDatabaseHas('post_moderation_decisions', [
            'post_id' => $duePost->id,
            'entrypoint' => 'scheduled',
            'decision' => 'blocked',
            'rule_version' => '9001',
        ]);
        Notification::assertSentToTimes($author, PostPublicationRejectedNotification::class, 1);
        Notification::assertSentTo(
            $author,
            PostPublicationRejectedNotification::class,
            fn (PostPublicationRejectedNotification $notification): bool => ! str_contains(
                json_encode($notification->toDatabase($author), JSON_THROW_ON_ERROR),
                'blockedphrase',
            ),
        );
    }

    public function test_due_scheduled_post_is_unchanged_when_publication_index_is_unavailable(): void
    {
        $author = $this->makeUser();
        $scheduledAt = now()->subMinute()->startOfSecond();
        $post = Post::create([
            'user_id' => $author->id,
            'type' => 'text',
            'status' => 'scheduled',
            'content' => 'Safe scheduled content',
            'scheduled_at' => $scheduledAt,
        ]);
        $this->prepareUnavailableForbiddenWordIndex();

        try {
            app(ScheduledPostPublisher::class)->publish($post->id, dueOnly: true);
            $this->fail('An unavailable publication index must not allow a scheduled post to publish.');
        } catch (ForbiddenWordIndexUnavailableException) {
            // The exception lets the scheduled worker retry the unchanged due post.
        }

        $post->refresh();
        $this->assertSame(PostStatus::SCHEDULED, $post->status);
        $this->assertEquals($scheduledAt, $post->scheduled_at);
        $this->assertSame(0, $author->refresh()->publications_count);
        Event::assertNotDispatched(PostCreatedEvent::class);
    }

    public function test_post_owner_can_edit_text_with_hashtags(): void
    {
        $author = $this->makeUser();
        $post = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'First draft']);
        $url = '/api/post/editor/'.$post->id;

        $this->actingAs($this->makeUser(), 'sanctum')
            ->patchJson($url, ['content' => 'Forbidden edit'])->assertForbidden();
        $this->actingAs($author, 'sanctum')
            ->patchJson($url, ['content' => ['Invalid text']])->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->patchJson($url, ['content' => 'Published #手工'])->assertOk();
        $this->assertSame('Published #手工', $post->refresh()->content);
        $this->assertTrue((bool) $post->edited);
    }

    private function makeUser(): User
    {
        $suffix = Str::lower(Str::random(12));

        return User::create([
            'first_name' => 'Publication', 'last_name' => 'Tester', 'username' => 'poll_'.$suffix,
            'email' => 'poll_'.$suffix.'@example.com', 'password' => bcrypt('test-password'),
            'status' => 'active', 'tips' => [], 'created_at' => now()->subDays(30),
        ]);
    }

    /** @param list<string> $words */
    private function prepareForbiddenWords(array $words): void
    {
        config(['moderation.forbidden_words.cache_store' => 'array']);
        $cache = Cache::store('array');
        $cache->flush();

        $version = 9001;
        $rules = [];
        foreach ($words as $index => $word) {
            $rules[] = ['id' => $index + 1, 'word' => $word];
        }
        $snapshot = ForbiddenWordMatcher::fromRules($rules)->toSnapshot();
        $cache->forever('moderation:forbidden:state', [
            'status' => 'ready', 'version' => $version, 'enabled' => true, 'mode' => 'block',
            'artifact' => $this->packForbiddenWordSnapshot($snapshot, $version),
        ]);

        // Simulate a long-lived worker that booted before settings were enabled.
        config(['moderation.forbidden_words.enabled' => false, 'moderation.forbidden_words.mode' => 'observe']);
        ForbiddenWordIndexStore::clearLocalCache();
    }

    private function prepareUnavailableForbiddenWordIndex(): void
    {
        config(['moderation.forbidden_words.cache_store' => 'array']);
        Cache::store('array')->flush();

        config(['moderation.forbidden_words.enabled' => true, 'moderation.forbidden_words.mode' => 'block']);
        ForbiddenWordIndexStore::clearLocalCache();
    }
}
