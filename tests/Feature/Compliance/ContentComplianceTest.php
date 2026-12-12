<?php

namespace Tests\Feature\Compliance;

use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Post\ContentRating;
use App\Enums\Post\PostStatus;
use App\Enums\Post\PostType;
use App\Enums\User\UserStatus;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Settings\GuestSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class ContentComplianceTest extends TestCase
{
    use CreatesUsers, DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['ads.feed.enabled' => false, 'security.app_key.enabled' => false, 'post.paginate_per' => 50]);
    }

    public function test_timeline_filters_rating_and_ai_and_keeps_unverified_nsfw_hidden(): void
    {
        $author = $this->activeUser();
        Sanctum::actingAs($author);
        $general = $this->postBy($author, ContentRating::GENERAL);
        $sensitive = $this->postBy($author, ContentRating::SENSITIVE, true);
        $adult = $this->postBy($author, ContentRating::NSFW, true);

        $this->getJson('/api/timeline/feed')->assertOk()
            ->assertJsonFragment(['id' => $general->id])
            ->assertJsonFragment(['id' => $sensitive->id])
            ->assertJsonMissing(['id' => $adult->id]);
        $this->getJson('/api/timeline/feed?rating=sensitive&ai_generated=true')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $sensitive->id);
        $this->getJson('/api/timeline/feed?rating=nsfw')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/timeline/feed?filter[ai_generated]=false')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $general->id);
        $this->getJson('/api/timeline/feed?rating[]=general')->assertUnprocessable();

        $author->update(['age_verified_at' => now()]);
        $this->getJson('/api/timeline/feed?filter[rating]=nsfw')->assertOk()->assertJsonPath('data.0.id', $adult->id);
        $this->putJson('/api/settings/content/preferences', ['show_sensitive_content' => false])->assertOk();
        $author->unsetRelation('privacySettings');
        $this->getJson('/api/settings/content/preferences')->assertOk()->assertJsonPath('data.show_sensitive_content', false);
        $this->getJson('/api/timeline/feed')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $general->id);
    }

    public function test_web_gate_redirects_and_confirmation_allows_the_publication(): void
    {
        $guestSettings = app(GuestSettings::class);
        $guestSettings->enabled = true;
        $guestSettings->save();
        $author = $this->activeUser();
        $adult = $this->postBy($author, ContentRating::NSFW);
        $path = '/publication/'.$adult->hash_id;
        $gate = route('age-gate', ['redirect' => $path]);

        $this->get('/nsfw/archive')->assertRedirect(route('age-gate', ['redirect' => '/nsfw/archive']));
        $this->get($path)->assertRedirect($gate);
        $this->get($gate)->assertOk()->assertSee('name="confirm"', false);
        $this->getJson('/api/guest/v1/post/'.$adult->hash_id)->assertRedirect($gate);

        $confirmation = $this->post('/age-gate', ['confirm' => 1, 'redirect' => $path]);
        $confirmation->assertRedirect($path)->assertSessionHas('age_verified', 1)->assertCookie('age_verified', '1');
        $this->get($path)->assertOk();
        $this->get('/nsfw/archive')->assertOk();

        $cookie = $confirmation->getCookie('age_verified', false);
        $this->withSession(['age_verified' => null]);
        $this->withCredentials()->withUnencryptedCookie('age_verified', $cookie->getValue())
            ->getJson('/api/guest/v1/post/'.$adult->hash_id)->assertOk()->assertJsonPath('data.post.id', $adult->id);
    }

    public function test_account_confirmation_is_persisted_and_external_redirects_are_rejected(): void
    {
        $author = $this->activeUser();
        $adult = $this->postBy($author, ContentRating::NSFW);
        $this->actingAs($author)->post('/age-gate', ['confirm' => 'yes', 'redirect' => '/%5Cexample.org'])
            ->assertRedirect('/');
        $this->assertNotNull($author->fresh()->age_verified_at);
        Sanctum::actingAs($author->fresh());
        $this->withSession(['age_verified' => null])->getJson('/api/timeline/post/'.$adult->hash_id)
            ->assertOk()->assertJsonPath('data.post.content_rating', 'nsfw');
    }

    public function test_post_editor_persists_rating_and_ai_and_exposes_the_badge_preference(): void
    {
        Event::fake([PostCreatedEvent::class]);
        Sanctum::actingAs($this->activeUser());

        $post = $this->postJson('/api/post/editor/create', [
            'content' => 'A publication with an AI-generated illustration.',
            'content_rating' => 'sensitive',
            'ai_generated' => true,
        ])->assertOk()->assertJsonPath('data.content_rating', 'sensitive')
            ->assertJsonPath('data.ai_generated', true)->assertJsonPath('data.meta.ai_badge_visible', true);
        $id = $post->json('data.id');
        $this->assertDatabaseHas('posts', ['id' => $id, 'is_sensitive' => true, 'is_ai_generated' => true]);

        config(['content.ai_generated.show_badge' => false]);
        $this->patchJson('/api/post/editor/'.$id, ['content_rating' => 'general', 'ai_generated' => true])
            ->assertOk()->assertJsonPath('data.content_rating', 'general')->assertJsonPath('data.ai_generated', true)
            ->assertJsonPath('data.meta.ai_badge_visible', false);
        $this->patchJson('/api/post/editor/'.$id, ['ai_generated' => false])->assertOk()->assertJsonPath('data.ai_generated', false);
        $this->assertDatabaseHas('posts', ['id' => $id, 'is_sensitive' => false, 'is_ai_generated' => false]);
    }

    public function test_age_locked_editor_response_only_contains_a_blurred_media_preview(): void
    {
        $author = $this->activeUser();
        Sanctum::actingAs($author);
        $post = $this->postBy($author, ContentRating::GENERAL);
        $post->update(['type' => PostType::IMAGE]);

        $image = imagecreatetruecolor(48, 48);
        ob_start();
        imagewebp($image);
        $preview = 'data:image/webp;base64,'.base64_encode(ob_get_clean());
        Media::withoutEvents(fn () => $post->media()->create([
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'disk' => 'public',
            'source_path' => 'compliance-fixture.webp',
            'lqip_base64' => $preview,
        ]));

        $response = $this->patchJson('/api/post/editor/'.$post->id, ['content_rating' => 'nsfw'])
            ->assertOk()->assertJsonPath('data.meta.age_locked', true)
            ->assertJsonPath('data.content', '')->assertJsonCount(0, 'data.relations.media')
            ->assertDontSee('compliance-fixture.webp');
        $blurred = $response->json('data.meta.blurred_preview');
        $this->assertIsString($blurred);
        $this->assertNotSame($preview, $blurred);

        $author->update(['age_verified_at' => now()]);
        $this->getJson('/api/timeline/post/'.$post->hash_id)->assertOk()
            ->assertJsonPath('data.post.meta.age_locked', false)->assertSee('compliance-fixture.webp');
    }

    private function activeUser(): User
    {
        return $this->makeUser(['status' => UserStatus::ACTIVE]);
    }

    private function postBy(User $author, ContentRating $rating, bool $ai = false): Post
    {
        return $author->posts()->create([
            'content' => 'Compliance fixture '.$rating->value,
            'type' => PostType::TEXT,
            'status' => PostStatus::ACTIVE,
            'content_rating' => $rating,
            'ai_generated' => $ai,
        ]);
    }
}
