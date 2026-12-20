<?php

namespace Tests\Feature\CreatorStudio;

use App\Enums\Ad\AdStatus;
use App\Enums\Post\PostStatus;
use App\Enums\User\FollowStatus;
use App\Enums\User\UserStatus;
use App\Events\User\Tag\TaggedPostPublished;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Livewire\Business\Account\Edit as EditBusinessAccount;
use App\Models\Post;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\Post\ScheduledPostPublisher;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class CreatorStudioTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    private const BASE = '/api/v1/creator/studio';

    protected function setUp(): void
    {
        parent::setUp();

        if (! $this->app->environment('testing') || DB::connection()->getDatabaseName() !== 'testing') {
            $this->markTestSkipped('Requires an isolated, migrated testing database.');
        }
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false, 'app.timezone' => 'Asia/Shanghai']);
        Event::fake([PostCreatedEvent::class, TaggedPostPublished::class]);
        $this->travelTo(Carbon::parse('2026-12-18T12:00:00Z'));
    }

    public function test_studio_requires_authentication(): void
    {
        $this->getJson(self::BASE.'/summary')->assertUnauthorized();
    }

    public function test_summary_counts_only_owned_visible_content_and_accepted_followers(): void
    {
        $owner = $this->activeUser();
        $other = $this->activeUser();
        $requested = $this->activeUser();
        $owner->followers()->create(['follower_id' => $other->id, 'status' => FollowStatus::FOLLOWING->value]);
        $owner->followers()->create(['follower_id' => $requested->id, 'status' => FollowStatus::REQUESTED->value]);
        $this->makePost($owner, PostStatus::ACTIVE);
        $this->makePost($owner, PostStatus::PUBLISHED);
        $draft = $this->makePost($owner, PostStatus::DRAFT);
        $this->saveSnapshot($owner, (string) $owner->id, $draft);
        $this->saveSnapshot($owner, 'other-client');

        $due = $this->makePost($owner, PostStatus::SCHEDULED, ['scheduled_at' => now()->subMinute()]);
        $next = collect(range(1, 4))->map(fn (int $hour) => $this->makePost($owner, PostStatus::SCHEDULED, [
            'scheduled_at' => now()->addHours($hour),
        ]));
        $this->makePost($other, PostStatus::SCHEDULED, ['scheduled_at' => now()->subHour()]);
        $this->makePost($owner, PostStatus::DELETED);
        $this->makePost($owner, PostStatus::PROCESSING_VIDEO);
        $ad = $owner->advertising()->create(['title' => 'Shadow source', 'status' => AdStatus::PUBLISHED]);
        $this->makePost($owner, PostStatus::ACTIVE, ['ad_id' => $ad->id]);

        Sanctum::actingAs($owner);
        $response = $this->getJson(self::BASE.'/summary')->assertOk()
            ->assertJsonPath('data.account.username', $owner->username)
            ->assertJsonPath('data.counts', ['published' => 2, 'scheduled' => 5, 'drafts' => 2, 'followers' => 1])
            ->assertJsonPath('data.upcoming.0.due', true)
            ->assertJsonPath('data.upcoming.1.due', false)
            ->assertJsonPath('data.upcoming.1.can_reschedule', true)
            ->assertJsonCount(4, 'data.upcoming');

        $this->assertSame([$due->id, ...$next->take(3)->pluck('id')->all()], array_column($response->json('data.upcoming'), 'id'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_library_paginates_owned_posts_and_filters_literal_text(): void
    {
        $owner = $this->activeUser();
        $other = $this->activeUser();
        $posts = collect(range(1, 21))->map(fn (int $index) => $this->makePost($owner, PostStatus::ACTIVE, [
            'content' => $index === 1 ? 'Literal 100%_record' : 'Ordinary 100ABrecord',
            'published_at' => now()->subDays($index),
            'views_count' => $index,
            'comments_count' => 4,
        ]));
        $posts[0]->reactions()->create(['unified_id' => '2764-fe0f', 'reactions_count' => 3, 'users' => []]);
        $posts[0]->reactions()->create(['unified_id' => '1f44d', 'reactions_count' => 11, 'users' => []]);
        $this->makePost($other, PostStatus::ACTIVE, ['views_count' => 1000, 'content' => 'Other literal 100%_record']);
        $this->makePost($owner, PostStatus::DMCA_REMOVED, ['content' => 'Removed literal 100%_record']);

        Sanctum::actingAs($owner);
        $this->getJson(self::BASE.'/library?stage=published&page=2')->assertOk()
            ->assertJsonPath('meta', ['current_page' => 2, 'last_page' => 2, 'total' => 21])
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $posts[20]->id);
        $this->getJson(self::BASE.'/library?stage=published&sort=oldest')->assertOk()
            ->assertJsonPath('data.0.id', $posts[20]->id);
        $this->getJson(self::BASE.'/library?sort=views')->assertOk()
            ->assertJsonPath('data.0.id', $posts[20]->id);
        $this->getJson(self::BASE.'/library?stage=published&q='.rawurlencode('100%_record'))->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $posts[0]->id)
            ->assertJsonPath('data.0.url', '/publication/'.$posts[0]->hash_id)
            ->assertJsonPath('data.0.views', 1)->assertJsonPath('data.0.likes', 3)->assertJsonPath('data.0.comments', 4);
        // Opening the workspace or an editor cannot manufacture audience impressions.
        $this->getJson(self::BASE.'/posts/'.$posts[0]->id)->assertOk();
        $this->assertSame(1, (int) DB::table('posts')->where('id', $posts[0]->id)->value('views_count'));
        $this->assertSame(0, DB::table('post_view_events')->whereIn('post_id', $posts->pluck('id'))->count());
        $this->getJson(self::BASE.'/library?q='.str_repeat('a', 121))
            ->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_library_merges_linked_drafts_and_searches_server_snapshots(): void
    {
        $owner = $this->activeUser();
        $other = $this->activeUser();
        $draft = $this->makePost($owner, PostStatus::DRAFT, ['content' => 'Old database draft']);
        $published = $this->makePost($owner, PostStatus::ACTIVE);
        $this->saveSnapshot($owner, (string) $owner->id, $draft, ['content' => 'matching <b>editor</b> &amp; post'], now()->subMinute());
        $this->saveSnapshot($owner, 'secondary-editor', $draft, ['content' => 'unselected snapshot']);
        $cloud = $this->saveSnapshot($owner, 'cloud-client', null, [
            'title' => 'Matching cloud title', 'content' => 'Autosaved without a post', 'type' => 'image',
            'relations' => ['media' => [['id' => 42]]],
        ]);
        $this->saveSnapshot($owner, 'stale-published', $published, ['content' => 'matching stale snapshot']);
        $this->saveSnapshot($other, 'foreign-cloud', null, ['content' => 'matching foreign snapshot']);

        Sanctum::actingAs($owner);
        $response = $this->getJson(self::BASE.'/library?stage=drafts&q=matching')->assertOk()
            ->assertJsonPath('meta.total', 2)->assertJsonCount(2, 'data');
        $items = collect($response->json('data'))->keyBy('id');
        $this->assertSame('matching editor & post', $items[$draft->id]['excerpt']);
        $this->assertSame('composer', $items[$draft->id]['draft_source']);
        $this->assertTrue($items[$draft->id]['can_resume']);
        $this->assertFalse($items[$draft->id]['can_reschedule']);
        $this->assertSame('cloud', $items['draft-'.$cloud->id]['draft_source']);
        $this->assertSame(1, $items['draft-'.$cloud->id]['media_count']);
        $this->assertFalse($items['draft-'.$cloud->id]['can_resume']);
        $this->assertNull($items['draft-'.$cloud->id]['hash_id']);
    }

    public function test_resume_only_points_to_the_existing_composers_restore_target(): void
    {
        $owner = $this->activeUser();
        $post = $this->makePost($owner, PostStatus::DRAFT, ['content' => 'Stored post body']);
        $cloud = $this->saveSnapshot($owner, (string) $owner->id, null, ['content' => 'Current composer autosave']);

        Sanctum::actingAs($owner);
        $this->getJson(self::BASE.'/library?stage=drafts&q=Stored')->assertOk()
            ->assertJsonPath('data.0.id', $post->id)->assertJsonPath('data.0.can_resume', false);
        $this->getJson(self::BASE.'/library?stage=drafts&q=autosave')->assertOk()
            ->assertJsonPath('data.0.id', 'draft-'.$cloud->id)->assertJsonPath('data.0.can_resume', true);
    }

    public function test_calendar_uses_status_specific_app_timezone_dates_and_counts_entire_month(): void
    {
        $owner = $this->activeUser();
        $other = $this->activeUser();
        $legacy = $this->makePost($owner, PostStatus::PUBLISHED, ['created_at' => $this->storedAt('2026-11-30T16:05:00Z')]);
        $active = $this->makePost($owner, PostStatus::ACTIVE, [
            'created_at' => $this->storedAt('2026-11-16T00:00:00Z'), 'published_at' => $this->storedAt('2026-12-01T08:00:00Z'),
        ]);
        $scheduled = $this->makePost($owner, PostStatus::SCHEDULED, ['scheduled_at' => $this->storedAt('2026-12-02T16:45:00Z')]);
        $draft = $this->makePost($owner, PostStatus::DRAFT, ['updated_at' => $this->storedAt('2026-12-03T01:00:00Z')]);
        $this->saveSnapshot($owner, (string) $owner->id, $draft, [], $this->storedAt('2026-12-04T02:00:00Z'));
        $cloud = $this->saveSnapshot($owner, 'cloud', null, [], $this->storedAt('2026-12-28T03:00:00Z'));
        $this->makePost($owner, PostStatus::ACTIVE, ['published_at' => $this->storedAt('2026-12-31T16:00:00Z')]);
        $this->makePost($other, PostStatus::ACTIVE, ['published_at' => $this->storedAt('2026-12-01T08:00:00Z')]);

        Sanctum::actingAs($owner);
        $counts = ['2026-12-01' => 2, '2026-12-03' => 1, '2026-12-04' => 1, '2026-12-28' => 1];
        $response = $this->getJson(self::BASE.'/calendar?month=2026-12')->assertOk()
            ->assertJsonPath('meta.timezone', 'Asia/Shanghai')->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.date', null)->assertJsonPath('meta.day_counts', $counts)
            ->assertJsonPath('data.0.timestamp', '2026-12-01T00:05:00+08:00');
        $this->assertSame([$legacy->id, $active->id, $scheduled->id, $draft->id, 'draft-'.$cloud->id], array_column($response->json('data'), 'id'));
        $this->getJson(self::BASE.'/calendar?month=2026-12&date=2026-12-04')->assertOk()
            ->assertJsonPath('meta.date', '2026-12-04')->assertJsonPath('meta.day_counts', $counts)
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $draft->id);
        $this->getJson(self::BASE.'/calendar?month=2026-12&date=2027-01-01')
            ->assertUnprocessable()->assertJsonValidationErrors('date');
        $this->getJson(self::BASE.'/calendar?month=2020-01')->assertUnprocessable()->assertJsonValidationErrors('month');
    }

    public function test_busy_calendar_day_is_paginated_without_truncating_month_counts(): void
    {
        $user = $this->activeUser();
        $at = $this->storedAt('2026-12-02T17:00:00Z');
        // Bulk insert intentionally avoids 101 unrelated post-creation events.
        Post::query()->insert(array_fill(0, 101, [
            'user_id' => $user->id, 'status' => PostStatus::ACTIVE->value, 'type' => 'text',
            'content' => 'Busy calendar', 'created_at' => $at, 'published_at' => $at,
        ]));

        Sanctum::actingAs($user);
        $this->getJson(self::BASE.'/calendar?month=2026-12&date=2026-12-03')->assertOk()
            ->assertJsonPath('meta.last_page', 2)->assertJsonPath('meta.day_counts.2026-12-03', 101)
            ->assertJsonCount(100, 'data');
        $this->getJson(self::BASE.'/calendar?month=2026-12&date=2026-12-03&page=2')->assertOk()
            ->assertJsonPath('meta.total', 101)->assertJsonCount(1, 'data');
    }

    public function test_only_owner_can_read_caption_and_reschedule_validated_scheduled_post(): void
    {
        $owner = $this->activeUser();
        $other = $this->activeUser();
        $due = $this->makePost($owner, PostStatus::SCHEDULED, ['scheduled_at' => now()->subMinute(), 'content' => "Full <b>caption</b>\nNew line"]);
        $draft = $this->makePost($owner, PostStatus::DRAFT);
        $active = $this->makePost($owner, PostStatus::ACTIVE);
        $ad = $owner->advertising()->create(['title' => 'Private shadow']);
        $shadow = $this->makePost($owner, PostStatus::ACTIVE, ['ad_id' => $ad->id]);
        $scheduleUrl = self::BASE.'/posts/'.$due->id.'/schedule';
        $change = ['scheduled_at' => '2026-12-20T02:00:00+08:00'];

        Sanctum::actingAs($other);
        $this->getJson(self::BASE.'/posts/'.$due->id)->assertNotFound();
        $this->patchJson($scheduleUrl, $change)->assertNotFound();

        Sanctum::actingAs($owner);
        $this->getJson(self::BASE.'/posts/'.$due->id)->assertOk()->assertJsonPath('data.content', $due->content);
        $this->getJson(self::BASE.'/posts/'.$shadow->id)->assertNotFound();
        $this->patchJson(self::BASE.'/posts/'.$draft->id.'/schedule', $change)->assertUnprocessable()->assertJsonValidationErrors('scheduled_at');
        $this->patchJson(self::BASE.'/posts/'.$active->id.'/schedule', $change)->assertUnprocessable();
        $this->patchJson($scheduleUrl, ['scheduled_at' => '2026-12-20T02:00:00'])->assertUnprocessable();
        $this->patchJson($scheduleUrl, ['scheduled_at' => '2026-12-18T11:59:00Z'])->assertUnprocessable();
        $this->patchJson($scheduleUrl, ['scheduled_at' => '2028-01-01T01:00:00Z'])->assertUnprocessable();
        $this->patchJson($scheduleUrl, $change)->assertOk()
            ->assertJsonPath('data.scheduled_at', $change['scheduled_at'])->assertJsonPath('data.due', false);

        // Simulate a worker which selected the old due row before this reschedule took its lock.
        $publisher = app(ScheduledPostPublisher::class);
        $this->assertNull($publisher->publish($due, dueOnly: true));
        $this->assertSame(PostStatus::SCHEDULED, $due->fresh()->status);
        $this->assertSame($this->storedAt($change['scheduled_at'])->format('Y-m-d H:i:s'), $due->fresh()->getRawOriginal('scheduled_at'));
        $this->assertSame(PostStatus::ACTIVE, $publisher->publish($due)?->status);
        $this->postJson('/api/v1/creator/posts/'.$due->id.'/cancel-schedule')->assertUnprocessable();
        $this->assertSame(PostStatus::ACTIVE, $due->fresh()->status);
        $this->assertSame(PostStatus::DRAFT, $draft->fresh()->status);
        Event::assertDispatchedTimes(PostCreatedEvent::class, 1);
    }

    public function test_business_workspace_respects_features_and_only_returns_safe_owned_management_data(): void
    {
        $owner = $this->activeUser();
        $other = $this->activeUser();
        config(['features.business_accounts.enabled' => false]);
        Sanctum::actingAs($owner);
        $this->getJson(self::BASE.'/business')->assertOk()->assertJsonPath('data', [
            'enabled' => false, 'account' => null, 'settings_href' => null, 'tools' => [],
        ]);

        config([
            'features.business_accounts.enabled' => true, 'features.ads.enabled' => true,
            'features.marketplace.enabled' => true, 'features.jobs.enabled' => false, 'features.wallet.enabled' => true,
        ]);
        $account = $owner->businessAccount()->create([
            'name' => 'Owned Business', 'billing_address' => ['street' => 'private-street'],
            'business_email' => 'business-private@example.com', 'tax_number' => 'private-tax', 'updated_at' => now(),
        ]);
        $ad = $owner->advertising()->create(['title' => 'Owned ad', 'status' => AdStatus::PUBLISHED]);
        $owner->advertising()->create(['title' => 'Owned paused ad', 'status' => AdStatus::PAUSED]);
        $owner->advertising()->create(['title' => 'Unpublished ad', 'status' => AdStatus::DRAFT]);
        $other->advertising()->create(['title' => 'Foreign ad', 'status' => AdStatus::PUBLISHED]);

        $result = $this->getJson(self::BASE.'/business')->assertOk()
            ->assertJsonPath('data.account', ['name' => 'Owned Business', 'status' => 'pending'])
            ->assertJsonPath('data.settings_href', '/business/settings')
            ->assertDontSee('business-private')->assertDontSee('private-street')->assertDontSee('private-tax')
            ->assertDontSee('Foreign ad')->assertDontSee('Unpublished ad');
        $tools = collect($result->json('data.tools'))->keyBy('key');
        $this->assertSame(['ads', 'market', 'wallet', 'notifications', 'settings'], $tools->keys()->all());
        $this->assertSame(['total' => 2, 'active' => 1], $tools['ads']['counts']);
        $this->assertSame('/business/ads/create', $tools['ads']['create_href']);
        $this->assertSame('/business/ads/'.$ad->id.'/show', $tools['ads']['recent'][1]['href']);
        $this->assertSame('/business/market', $tools['market']['href']);
        $this->assertSame('/business/notifications', $tools['notifications']['href']);
        $this->assertNull($tools['notifications']['counts']);

        $account->update(['verified' => true]);
        $this->getJson(self::BASE.'/business')->assertOk()->assertJsonPath('data.account.status', 'verified');
        Sanctum::actingAs($other);
        $this->getJson(self::BASE.'/business')->assertOk()->assertJsonPath('data.account', null)->assertJsonPath('data.settings_href', '/business/settings');
        $this->assertFalse($other->businessAccount()->exists());
    }

    public function test_existing_business_settings_editor_can_onboard_an_imported_account(): void
    {
        $user = $this->activeUser();
        $other = $this->activeUser();
        $otherAccount = $other->businessAccount()->create(['name' => 'Other company', 'billing_address' => []]);
        config(['features.business_accounts.enabled' => true]);
        $this->actingAs($user);

        $form = [
            'name' => 'Studio company', 'description' => 'A creator business',
            'business_email' => 'business@example.com', 'business_phone' => '+123456789',
            'country' => world_countries()[0]['key'], 'city' => 'Test city', 'state' => null,
            'address_line1' => 'Test address', 'address_line2' => null, 'postal_code' => '10000',
            'tax_number' => 'TEST-0001', 'billing_address' => 'Test billing address', 'website' => null,
        ];
        $editor = Livewire::test(EditBusinessAccount::class)->assertSet('formData.name', $user->name);
        $this->assertFalse($user->businessAccount()->exists());
        $editor->set('formData', $form)->call('submitForm')->assertHasNoErrors()->assertRedirect(route('business.settings.index'));
        $account = $user->businessAccount()->firstOrFail();
        $this->assertSame('Studio company', $account->name);
        $this->assertFalse($account->verified);
        $account->update(['verified' => true, 'is_reviewed' => true]);

        Livewire::test(EditBusinessAccount::class)->set('formData.name', 'Updated company')->call('submitForm')->assertHasNoErrors();
        $this->assertSame(1, $user->businessAccount()->count());
        $this->assertSame('Updated company', $account->fresh()->name);
        $this->assertFalse($account->fresh()->verified);
        $this->assertFalse($account->fresh()->is_reviewed);
        $this->assertSame('Other company', $otherAccount->fresh()->name);
    }

    private function activeUser(): User
    {
        return $this->makeUser(['status' => UserStatus::ACTIVE]);
    }

    private function makePost(User $user, PostStatus $status, array $fields = []): Post
    {
        return $user->posts()->create($fields + ['content' => 'A post caption', 'type' => 'text', 'status' => $status]);
    }

    private function saveSnapshot(User $user, string $key, ?Post $post = null, array $payload = [], ?Carbon $at = null): PostDraft
    {
        return PostDraft::create([
            'user_id' => $user->id, 'key' => $key, 'post_id' => $post?->id, 'payload' => $payload,
            'updated_at' => $at ?? now(),
        ]);
    }

    private function storedAt(string $instant): Carbon
    {
        return Carbon::parse($instant)->setTimezone(date_default_timezone_get());
    }
}
