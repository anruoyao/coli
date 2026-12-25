<?php

namespace Tests\Feature\Admin;

use App\Events\Admin\User\UserStatusChangedEvent;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\AdminConfigChangeLog;
use App\Models\AppealTicket;
use App\Models\Post;
use App\Models\User;
use App\Services\Wallet\CashoutService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(UserOnlineMiddleware::class);
    }

    public function test_admin_pages_render_and_a_mixed_batch_updates_the_queue_and_audit(): void
    {
        $admin = $this->user('root');
        $author = $this->user();
        $reporter = $this->user();
        $this->actingAs($admin);
        $post = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Pending text', 'moderation_queued_at' => now()]);
        $collection = $author->collections()->create(['title' => 'Pending collection']);
        $collection->forceFill(['moderation_queued_at' => now()])->save();
        $report = $post->reports()->create(['reporter_id' => $reporter->id, 'type' => 'post', 'reason_index' => 3, 'priority' => 'urgent']);
        DB::table('user_activity_days')->insert(['user_id' => $author->id, 'day' => today()->toDateString()]);

        $this->get(route('admin.dash.index', ['days' => 30]))->assertOk()->assertSee('Registration funnel');
        $this->get(route('admin.moderation.index'))->assertOk()->assertSee('Pending collection')->assertSee('Pending text');
        $this->get(route('admin.moderation.index', ['reporter_id' => $reporter->id, 'severity' => 3]))->assertOk()->assertSee('Pending text')->assertDontSee('Pending collection');
        $this->get(route('admin.moderation.reports', ['post', $post->id]))->assertOk()->assertSee($reporter->username);
        $response = $this->get(route('admin.moderation.export'))->assertOk()->assertDownload('moderation.csv');
        $this->assertStringContainsString('report,'.$report->id, $response->streamedContent());
        $this->get(route('admin.users.index'))->assertOk()->assertSee($author->username);
        $this->get(route('admin.users.show', $author->id))->assertOk();
        $this->get(route('admin.users.index', ['search' => $author->username, 'filters' => 'save']))->assertOk()->assertDontSee($reporter->username);
        $this->get(route('admin.users.index'))->assertOk()->assertDontSee($reporter->username);
        $this->get(route('admin.users.index', ['filters' => 'apply']))->assertOk()->assertSee($reporter->username);
        foreach (['posts', 'collections', 'finance', 'reports', 'devices', 'history', 'appeals'] as $section) {
            $this->get(route('admin.users.overview', ['userId' => $author->id, 'section' => $section]))->assertOk()->assertSee('User 360');
        }
        $this->get(route('admin.permissions.index'))->assertOk();
        $this->get(route('admin.system.index'))->assertOk()->assertSee('Failed jobs');

        $action = ['items' => ['post:'.$post->id, 'collection:'.$collection->id, 'report:'.$report->id],
            'decision' => 'approve', 'level' => 2, 'category' => 'policy', 'reason' => 'Reviewed together'];
        $this->post(route('admin.moderation.decide'), $action)->assertRedirect();
        $this->assertNull($post->fresh()->moderation_queued_at);
        $this->assertSame('published', $collection->fresh()->status->value);
        $this->assertSame('processed', $report->fresh()->status->value);
        $this->assertSame(3, AdminConfigChangeLog::where('config_key', 'moderation')->where('action', 'approve')->where('admin_id', $admin->id)->count());
        $this->post(route('admin.moderation.decide'), $action)->assertConflict();
        $this->get(route('admin.audit.index', ['area' => 'moderation']))->assertOk()->assertSee('Reviewed together');
        $export = $this->get(route('admin.audit.export', ['area' => 'moderation']))->assertOk()->assertDownload('admin-audit.csv');
        $this->assertStringContainsString(',moderation,approve,post,'.$post->id, $export->streamedContent());
    }

    public function test_permissions_revoke_access_and_sensitive_account_changes_need_a_second_actor(): void
    {
        Event::fake([UserStatusChangedEvent::class]);
        $root = $this->user('root');
        $admin = $this->user('admin');
        $moderator = $this->user('moderator');
        $author = $this->user();
        $this->actingAs($moderator)->get(route('admin.moderation.index'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($root)->post(route('admin.permissions.save'), [
            'role' => 'moderator', 'permissions' => ['dashboard.view'], 'expected' => config('admin_operations.moderator_defaults'),
        ])->assertRedirect();
        $this->actingAs($moderator)->get(route('admin.moderation.index'))->assertForbidden();

        config(['admin_operations.dual_review' => true]);
        $this->actingAs($admin)->post(route('admin.users.status'), [
            'ids' => [$author->id], 'decision' => 'ban', 'reason' => 'Account investigation',
        ])->assertRedirect();
        $this->assertSame('active', $author->fresh()->status->value);
        $review = DB::table('admin_reviews')->where('requester_id', $admin->id)->sole();
        $url = route('admin.reviews.resolve', $review->id);
        $this->post($url, ['decision' => 'approve', 'reason' => 'Reviewed'])->assertForbidden();
        $this->actingAs($root)->post($url, ['decision' => 'approve', 'reason' => 'Reviewed'])->assertRedirect();
        $this->assertSame('blocked', $author->fresh()->status->value);
        $this->post($url, ['decision' => 'approve', 'reason' => 'Reviewed'])->assertNotFound();
        $this->post(route('admin.users.appeals.open', $author->id), ['message' => 'Please check my account.'])->assertRedirect();
        $this->get(route('admin.users.overview', ['userId' => $author->id, 'section' => 'appeals']))->assertOk()->assertSee('Please check my account.');
    }

    public function test_legacy_moderation_and_withdrawals_use_review_and_audit(): void
    {
        config(['admin_operations.dual_review' => true, 'security.app_key.enabled' => false]);
        $admin = $this->user('admin');
        $root = $this->user('root');
        $author = $this->user();
        $collection = $author->collections()->create(['title' => 'Existing collection', 'status' => 'published']);
        $wallet = $author->wallet()->create(['wallet_number' => 'OPS-'.Str::random(12), 'balance' => 50, 'currency' => 'CNY']);
        $cashout = (new CashoutService($author))->requestCashout(['amount' => 20, 'payment_method' => 'bank', 'credentials' => 'fixture']);

        $this->actingAs($admin)->post(route('admin.collections.reject', $collection->id), ['reason' => 'Needs revision'])->assertRedirect();
        $this->assertSame('published', $collection->fresh()->status->value);
        $this->post(route('admin.collections.unpublish', $collection->id))->assertConflict();
        $this->post(route('admin.cashouts.reject', $cashout->id))->assertRedirect();
        $this->assertSame('30.00', $wallet->fresh()->getRawOriginal('balance'));

        $this->actingAs($root);
        foreach (DB::table('admin_reviews')->where('requester_id', $admin->id)->pluck('id') as $id) {
            $this->post(route('admin.reviews.resolve', $id), ['decision' => 'approve', 'reason' => 'Reviewed'])->assertRedirect();
        }
        $this->assertSame('archived', $collection->fresh()->status->value);
        $this->assertSame('rejected', $cashout->fresh()->status->value);
        $this->assertSame('50.00', $wallet->fresh()->getRawOriginal('balance'));
        $this->actingAs($author, 'sanctum')->patchJson('/api/v1/collections/'.$collection->slug, ['status' => 'published'])->assertUnprocessable();
    }

    public function test_moderator_can_queue_reported_content_and_rejection_hides_quoted_text(): void
    {
        $moderator = $this->user('moderator');
        $author = $this->user();
        $post = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Reported content']);
        $quote = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'quote_post_id' => $post->id]);
        $route = route('admin.moderation.queue', ['post', $post->id]);
        $this->actingAs($moderator)->post($route)->assertForbidden();
        $post->reports()->create(['reporter_id' => $this->user()->id, 'type' => 'post', 'reason_index' => 0]);
        $this->get(route('admin.moderation.index'))->assertOk()->assertSee('Queue reported post');
        $this->post($route)->assertRedirect();
        $this->post(route('admin.moderation.decide'), [
            'items' => ['post:'.$post->id], 'decision' => 'reject', 'level' => 2, 'category' => 'safety', 'reason' => 'Confirmed violation',
        ])->assertRedirect();
        $this->assertSame('deleted', $post->fresh()->status->value);
        $this->assertNull($quote->fresh()->quotedPost);
    }

    public function test_payment_webhook_health_records_status_without_payload(): void
    {
        $this->postJson('/payment/yoo_kassa/webhook', ['unexpected' => 'sample'])->assertStatus(400);
        $this->postJson('/payment/yoo_kassa/webhook', ['unexpected' => 'sample'])->assertStatus(400);
        $this->assertDatabaseHas('webhook_delivery_summaries', ['provider' => 'yoo_kassa', 'http_status' => 400, 'deliveries' => 2]);
    }

    public function test_chinese_overview_links_to_matching_permission_filtered_worklists(): void
    {
        $moderator = $this->user('moderator');
        $moderator->forceFill(['language' => 'zh'])->save();
        $root = $this->user('root');
        $author = $this->user();
        $other = $this->user();
        $post = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Late report fixture']);
        $recentPost = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Future report fixture']);
        $post->reports()->create(['reporter_id' => $other->id, 'type' => 'post', 'reason_index' => 0])
            ->forceFill(['due_at' => now()->subHour()])->save();
        $recentPost->reports()->create(['reporter_id' => $other->id, 'type' => 'post', 'reason_index' => 0])
            ->forceFill(['due_at' => now()->addHour()])->save();
        foreach (['open' => 'Open appeal fixture', 'reviewing' => 'Reviewing appeal fixture', 'resolved' => 'Closed appeal fixture'] as $status => $subject) {
            AppealTicket::create(['uuid' => Str::uuid()->toString(), 'user_id' => $author->id, 'type' => 'other',
                'subject' => $subject, 'message' => 'Fixture message', 'status' => $status]);
        }
        foreach ([[$moderator, 'moderation', 'Own review fixture'], [$root, 'moderation', 'Other review fixture'], [$root, 'withdrawal', 'Finance review fixture']] as [$requester, $action, $reason]) {
            DB::table('admin_reviews')->insert(['requester_id' => $requester->id, 'action' => $action,
                'payload' => json_encode(['reason' => $reason], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
        }

        $overdue = route('admin.moderation.index', ['type' => 'report', 'sla' => 'overdue']);
        $activeAppeals = route('admin.appeals.index', ['status' => 'active']);
        $otherReviews = route('admin.reviews.index', ['filter' => 'actionable']);
        $this->actingAs($moderator)->get(route('admin.dash.index'))
            ->assertOk()->assertSee('data-theme="light" lang="zh"', false)->assertSee('待处理事项')
            ->assertSee($overdue)->assertSee($activeAppeals)->assertSee($otherReviews)
            ->assertDontSee(route('admin.payments.index'))->assertDontSee(route('admin.system.index'));
        $this->get($overdue)->assertOk()->assertSee('Late report fixture')->assertDontSee('Future report fixture');
        $this->get($activeAppeals)->assertOk()->assertSee('Open appeal fixture')->assertSee('Reviewing appeal fixture')->assertDontSee('Closed appeal fixture');
        $this->get($otherReviews)->assertOk()->assertSee('Other review fixture')->assertDontSee('Own review fixture')->assertDontSee('Finance review fixture');
        $this->get(route('admin.reviews.index', ['filter' => 'mine']))->assertOk()->assertSee('Own review fixture')->assertDontSee('Other review fixture');
    }

    private function user(string $role = 'user'): User
    {
        $username = 'operations_'.Str::lower(Str::random(12));

        return User::create([
            'first_name' => 'Admin', 'last_name' => 'Fixture', 'username' => $username, 'email' => $username.'@example.com',
            'password' => 'fixture-password', 'status' => 'active', 'role' => $role, 'tips' => [],
        ]);
    }
}
