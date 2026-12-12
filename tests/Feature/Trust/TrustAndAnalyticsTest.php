<?php

namespace Tests\Feature\Trust;

use App\Enums\Post\PostStatus;
use App\Enums\ReportStatus;
use App\Enums\User\UserRole;
use App\Enums\User\UserStatus;
use App\Enums\User\UserType;
use App\Models\AppealTicket;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Services\Feedback\ReportPriorityAssigner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Middleware\UserOnlineMiddleware;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class TrustAndAnalyticsTest extends TestCase
{
    use DatabaseTransactions;
    use CreatesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('mariawk_cn', DB::connection()->getDatabaseName());
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        config([
            'security.app_key.enabled' => false,
            'logging.log_requests' => false,
        ]);
    }

    public function test_device_action_quota_returns_audited_429(): void
    {
        config([
            'security.device_max' => 1,
            'security.device_decay' => 600,
            'security.actions.wallet-transfer' => [
                'paths' => ['wallet/transfer'], 'max' => 50, 'decay' => 600,
            ],
        ]);
        $user = $this->makeUser();
        $this->actingAs($user, 'sanctum')->withCredentials()->withUnencryptedCookie('device_id', 'trust-device-cookie');

        $firstResponse = $this->withUnencryptedCookie('device_id', 'trust-device-cookie')->postJson('/api/wallet/transfer');
        $this->assertNotSame(429, $firstResponse->status());
        $this->assertSame(1, cache()->get('abuse:wallet-transfer:d'.hash('sha256', 'trust-device-cookie')));
        $this->withUnencryptedCookie('device_id', 'trust-device-cookie')->postJson('/api/wallet/transfer')->assertStatus(429)
            ->assertHeader('X-RateLimit-Limit', '1');

        $this->assertDatabaseHas('api_throttle_events', [
            'dimension' => 'device',
            'identifier' => hash('sha256', 'trust-device-cookie'),
            'category' => 'abuse:device:wallet-transfer',
            'action' => 'wallet-transfer',
        ]);
    }

    public function test_report_priority_sla_breach_and_due_date_order_are_calculated(): void
    {
        $reporter = $this->makeUser(['verified' => true]);
        $target = $this->makeUser();
        $earlierDue = $this->makeReport($reporter, $target, 3);
        app(ReportPriorityAssigner::class)->assign($earlierDue, $reporter);
        $this->assertSame('urgent', $earlierDue->refresh()->priority);
        $this->assertTrue($earlierDue->due_at->between(now()->addHours(3), now()->addHours(5)));

        $laterDue = $this->makeReport($reporter, $target, 0);
        app(ReportPriorityAssigner::class)->assign($laterDue, $reporter);
        $earlierDue->update(['due_at' => now()->subMinute()]);
        $this->assertTrue($earlierDue->refresh()->sla_breached);
        $this->assertFalse($laterDue->refresh()->sla_breached);

        $ordered = Report::whereIn('id', [$earlierDue->id, $laterDue->id])->orderBy('due_at')->pluck('id')->all();
        $this->assertSame([$earlierDue->id, $laterDue->id], $ordered);
    }

    public function test_appeal_ticket_user_staff_workflow_and_access_are_audited(): void
    {
        $user = $this->makeUser(['status' => UserStatus::BLOCKED, 'status_reason' => 'Policy review']);
        $this->actingAs($user)->from('/appeals')->post('/appeals', [
            'type' => 'ban', 'subject' => 'Account restriction review',
            'message' => 'Please review the restriction on my account.',
        ])->assertRedirect('/appeals');
        $ticket = AppealTicket::where('user_id', $user->id)->firstOrFail();
        $this->get('/appeals')->assertOk()->assertSee('Account restriction review');

        $other = $this->makeUser();
        $this->actingAs($other)->get('/appeals')->assertOk()->assertDontSee('Account restriction review');

        $admin = $this->makeUser(['role' => UserRole::ROOT, 'status' => UserStatus::ACTIVE]);
        $this->actingAs($admin)->post(route('admin.appeals.assign', $ticket->uuid), [
            'assignee_id' => $admin->id,
        ])->assertRedirect();
        $ticket->refresh();
        $this->assertSame('reviewing', $ticket->status);
        $this->assertSame($admin->id, $ticket->assignee_id);

        $this->post(route('admin.appeals.reply', $ticket->uuid), ['message' => 'We are reviewing your appeal.'])->assertRedirect();
        $this->actingAs($user)->post(route('user.appeals.reply', $ticket->uuid), ['message' => 'Thank you for reviewing this.'])->assertRedirect();
        $this->assertSame(3, $ticket->messages()->count());

        $this->actingAs($admin)->post(route('admin.appeals.close', $ticket->uuid), [
            'status' => 'resolved', 'resolution' => 'The restriction was reviewed and removed.',
        ])->assertRedirect();
        $this->assertSame('resolved', $ticket->fresh()->status);
        $this->assertNotNull($ticket->fresh()->resolved_at);
        $this->assertSame(UserStatus::ACTIVE, $user->fresh()->status);
        $this->assertDatabaseHas('admin_config_change_logs', [
            'config_key' => 'appeal_tickets', 'action' => 'resolved', 'subject_id' => $ticket->id,
        ]);
    }

    public function test_analytics_aggregation_is_idempotent_and_dashboard_returns_daily_values(): void
    {
        $creator = $this->makeUser(['type' => UserType::AUTHOR]);
        $viewer = $this->makeUser();
        $date = today()->subDay()->toDateString();
        $timestamp = Carbon::parse($date)->setTime(14, 30);
        $post = $this->makePost($creator, ['created_at' => $timestamp, 'updated_at' => $timestamp]);

        foreach (['view-a', 'view-b'] as $key) {
            DB::table('post_view_events')->insert([
                'post_id' => $post->id, 'date' => $date,
                'unique_key' => hash('sha256', $post->id.'|'.$key), 'event_at' => $timestamp,
            ]);
        }
        foreach ([['like', 'like-a'], ['share', 'share-a'], ['follow', 'follow-a']] as [$type, $key]) {
            DB::table('creator_analytics_events')->insert([
                'user_id' => $creator->id,
                'post_id' => $type === 'follow' ? null : $post->id,
                'actor_id' => $viewer->id,
                'event_type' => $type,
                'unique_key' => hash('sha256', $key),
                'event_at' => $timestamp,
            ]);
        }
        DB::table('profile_view_events')->insert([
            'user_id' => $creator->id, 'date' => $date,
            'unique_key' => hash('sha256', 'profile-a'), 'event_at' => $timestamp,
        ]);
        DB::table('comments')->insert([
            'post_id' => $post->id,
            'user_id' => $viewer->id,
            'content' => 'A useful comment',
            'text_language' => 'en',
            'created_at' => $timestamp->format('Y-m-d H:i:s'),
            'updated_at' => $timestamp->format('Y-m-d H:i:s'),
        ]);

        $this->artisan('analytics:aggregate', ['--date' => $date])->assertSuccessful();
        $firstPostStats = DB::table('post_stats_daily')->where('post_id', $post->id)->where('date', $date)->first();
        $firstUserStats = DB::table('user_stats_daily')->where('user_id', $creator->id)->where('date', $date)->first();
        $this->assertSame(2, (int) $firstPostStats->views);
        $this->assertSame(1, (int) $firstPostStats->likes);
        $this->assertSame(1, (int) $firstPostStats->comments);
        $this->assertSame(1, (int) $firstPostStats->shares);
        $this->assertSame(1, (int) $firstUserStats->followers_delta);
        $this->assertSame(1, (int) $firstUserStats->posts_count);
        $this->assertSame(1, (int) $firstUserStats->profile_views);

        $this->artisan('analytics:aggregate', ['--date' => $date])->assertSuccessful();
        $this->assertSame(1, DB::table('post_stats_daily')->where('post_id', $post->id)->where('date', $date)->count());
        $this->assertSame(2, (int) DB::table('post_stats_daily')->where('post_id', $post->id)->where('date', $date)->value('views'));

        $this->actingAs($creator, 'sanctum')->getJson('/api/v1/creator/analytics?days=7')->assertOk()
            ->assertJsonPath('data.totals.views', 2)
            ->assertJsonPath('data.totals.likes', 1)
            ->assertJsonPath('data.totals.comments', 1)
            ->assertJsonPath('data.totals.shares', 1)
            ->assertJsonPath('data.totals.profile_views', 1)
            ->assertJsonPath('data.totals.followers_delta', 1)
            ->assertJsonPath('data.top_posts.0.id', $post->id);
    }

    private function makePost(User $user, array $overrides = []): Post
    {
        return Post::create(array_merge([
            'user_id' => $user->id,
            'type' => 'text',
            'status' => PostStatus::ACTIVE,
            'content' => 'Analytics trust test post',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function makeReport(User $reporter, User $target, int $reasonIndex): Report
    {
        return $target->reports()->create([
            'reporter_id' => $reporter->id,
            'type' => 'post',
            'status' => ReportStatus::PENDING,
            'reason_index' => $reasonIndex,
        ]);
    }
}
