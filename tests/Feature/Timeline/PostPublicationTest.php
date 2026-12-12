<?php

namespace Tests\Feature\Timeline;

use App\Events\User\Timeline\PostCreatedEvent;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Jobs\User\Translation\PreparePostTranslations;
use App\Models\Post;
use App\Models\User;
use App\Services\Censor\CensorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostPublicationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Event::fake([PostCreatedEvent::class]);
        Queue::fake([PreparePostTranslations::class]);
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

    public function test_post_owner_can_edit_text_with_hashtags(): void
    {
        $author = $this->makeUser();
        $post = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'First draft']);
        $url = '/api/post/editor/'.$post->id;

        $this->actingAs($this->makeUser(), 'sanctum')
            ->patchJson($url, ['content' => 'Forbidden edit'])->assertForbidden();
        $this->actingAs($author, 'sanctum')
            ->patchJson($url, ['content' => ['Invalid text']])->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->mock(CensorService::class, function ($mock) {
            $mock->shouldReceive('setUser')->once()->andReturnSelf();
            $mock->shouldReceive('censor')->once()->with('Published #手工');
        });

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
}
