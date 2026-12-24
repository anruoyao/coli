<?php

namespace Tests\Feature\ContentTools;

use App\Events\User\Timeline\PostCreatedEvent;
use App\Models\Media;
use App\Models\Post;
use App\Models\PostDraft;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ContentToolsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        Event::fake([PostCreatedEvent::class]);
    }

    public function test_scheduled_publication_is_idempotent_and_hidden_until_published(): void
    {
        $author = $this->makeUser('scheduled');
        $this->actingAs($author, 'sanctum');

        $this->postJson('/api/post/editor/create', [
            'content' => 'Scheduled post',
            'scheduled_at' => now()->addHour()->toIso8601String(),
            'license' => 'cc_by',
        ])->assertOk()->assertJsonPath('data.status', 'scheduled');

        $post = Post::where('user_id', $author->id)->latest('id')->firstOrFail();
        $this->assertSame('scheduled', $post->status->value);
        $this->assertSame(0, $author->refresh()->publications_count);
        $this->assertFalse(Post::active()->whereKey($post->id)->exists());

        $post->update(['scheduled_at' => now()->subMinute()]);
        $this->artisan('posts:publish-scheduled')->assertExitCode(0);
        $this->assertSame('active', $post->refresh()->status->value);
        $this->assertNotNull($post->published_at);
        $this->assertSame(1, $author->refresh()->publications_count);
        Event::assertDispatchedTimes(PostCreatedEvent::class, 1);

        $this->artisan('posts:publish-scheduled')->assertExitCode(0);
        $this->assertSame(1, $author->refresh()->publications_count);
        Event::assertDispatchedTimes(PostCreatedEvent::class, 1);
    }

    public function test_server_draft_api_is_scoped_to_the_authenticated_user(): void
    {
        $owner = $this->makeUser('draft-owner');
        $other = $this->makeUser('draft-other');

        $this->actingAs($owner, 'sanctum')
            ->putJson('/api/v1/post/drafts/editor', [
                'payload' => ['content' => 'Server draft'],
            ])->assertOk()->assertJsonPath('data.key', 'editor');

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/post/drafts')
            ->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/post/drafts')
            ->assertOk()->assertJsonPath('data.0.payload.content', 'Server draft');

        $this->actingAs($other, 'sanctum')
            ->deleteJson('/api/v1/post/drafts/editor')->assertOk();
        $this->assertDatabaseHas('post_drafts', ['user_id' => $owner->id, 'key' => 'editor']);
    }

    public function test_calendar_aggregates_post_states_and_server_drafts(): void
    {
        $author = $this->makeUser('calendar');
        $month = now()->startOfMonth();
        Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'draft', 'content' => 'Draft', 'created_at' => $month->copy()->addDay()]);
        Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'scheduled', 'content' => 'Scheduled', 'scheduled_at' => $month->copy()->addDays(2)]);
        Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Published', 'published_at' => $month->copy()->addDays(3)]);
        PostDraft::create(['user_id' => $author->id, 'key' => 'editor', 'payload' => ['content' => 'Autosaved'], 'updated_at' => $month->copy()->addDays(4)]);

        $this->actingAs($author, 'sanctum')
            ->getJson('/api/v1/creator/calendar?month='.$month->format('Y-m'))
            ->assertOk()
            ->assertJsonPath('meta.month', $month->format('Y-m'))
            ->assertJsonCount(4, 'data');
    }

    public function test_calendar_shows_async_publication_rejection_for_an_older_draft(): void
    {
        $author = $this->makeUser('rejected-calendar');
        $post = Post::create([
            'user_id' => $author->id,
            'type' => 'text',
            'status' => 'draft',
            'content' => 'Draft returned by moderation',
            'created_at' => now()->subMonths(2),
        ]);
        $rejectedAt = now()->startOfMinute();
        DB::table('post_moderation_decisions')->insert([
            'post_id' => $post->id,
            'entrypoint' => 'scheduled',
            'decision' => 'blocked',
            'rule_ids' => json_encode([7], JSON_THROW_ON_ERROR),
            'rule_version' => '42',
            'created_at' => $rejectedAt,
        ]);

        $this->actingAs($author, 'sanctum')
            ->getJson('/api/v1/creator/calendar?month='.now()->format('Y-m'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $post->id)
            ->assertJsonPath('data.0.publication_rejection.message', __('api/editor.forbidden_word_blocked'))
            ->assertJsonPath('data.0.publication_rejection.created_at', $rejectedAt->toIso8601String());
    }

    public function test_license_validation_and_shot_metadata_are_returned(): void
    {
        $author = $this->makeUser('metadata');
        $this->actingAs($author, 'sanctum');

        $this->postJson('/api/post/editor/create', ['content' => 'Bad license', 'license' => 'gpl'])
            ->assertUnprocessable()->assertJsonValidationErrors('license');

        $response = $this->postJson('/api/post/editor/create', [
            'content' => 'Camera details',
            'license' => 'cc_by_nc',
            'shot_metadata' => [
                'camera' => 'Camera X', 'lens' => '50mm', 'iso' => '400',
                'aperture' => 'f/2.8', 'shutter' => '1/125', 'focal_length' => '50mm', 'location' => 'Shanghai'
            ],
        ])->assertOk();

        $post = Post::findOrFail($response->json('data.id'));
        $this->assertSame('cc_by_nc', $response->json('data.license'));
        $this->assertSame('Camera X', $response->json('data.shot_metadata.camera'));

        $this->getJson('/api/timeline/post/'.$post->hash_id)
            ->assertOk()
            ->assertJsonPath('data.post.license', 'cc_by_nc')
            ->assertJsonPath('data.post.shot_metadata.lens', '50mm');
    }

    public function test_album_media_is_ordered_for_lightbox_data(): void
    {
        $author = $this->makeUser('album');
        $post = Post::create(['user_id' => $author->id, 'type' => 'image', 'status' => 'active', 'content' => 'Album']);
        Media::create(['mediaable_id' => $post->id, 'mediaable_type' => $post->getMorphClass(), 'source_path' => 'two.webp', 'type' => 'image', 'status' => 'processed', 'disk' => 'public', 'size' => 1, 'order' => 2]);
        Media::create(['mediaable_id' => $post->id, 'mediaable_type' => $post->getMorphClass(), 'source_path' => 'one.webp', 'type' => 'image', 'status' => 'processed', 'disk' => 'public', 'size' => 1, 'order' => 1]);

        $this->actingAs($author, 'sanctum')
            ->getJson('/api/timeline/post/'.$post->hash_id)
            ->assertOk()
            ->assertJsonPath('data.post.relations.media.0.order', 1)
            ->assertJsonPath('data.post.relations.media.1.order', 2);
    }

    private function makeUser(string $prefix): User
    {
        $suffix = Str::lower(Str::random(12));

        return User::create([
            'first_name' => 'Content', 'last_name' => 'Tools', 'username' => $prefix.'_'.$suffix,
            'email' => $prefix.'_'.$suffix.'@example.com', 'password' => bcrypt('test-password'),
            'status' => 'active', 'tips' => [], 'created_at' => now()->subDays(30),
        ]);
    }
}
