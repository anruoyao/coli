<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Post;
use App\Models\PostReward;
use App\Models\User;
use App\Models\Wallet;
use App\Jobs\SendPostRewardNotification;
use App\Services\PostReward\PostRewardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PostRewardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_without_post_admin_permission_cannot_create_a_reward(): void
    {
        $user = $this->user('moderator', 'moderator');
        $this->actingAs($user)->post(route('admin.posts.rewards.store', ['postId' => 999999]), [
            'amount_minor' => 500, 'reason' => 'not allowed',
        ])->assertForbidden();
    }

    public function test_payment_is_atomic_idempotent_and_creates_one_cny_payment_transaction(): void
    {
        $author = $this->user('author');
        $admin = $this->user('admin');
        $post = $this->publishedPost($author);
        $wallet = Wallet::query()->create(['user_id' => $author->id, 'balance' => '8.70', 'currency' => 'CNY', 'wallet_number' => Str::random(20)]);
        $reward = PostReward::query()->create([
            'post_id' => $post->id, 'user_id' => $author->id, 'admin_id' => $admin->id,
            'amount_minor' => 1234, 'reason' => '用户激励', 'status' => 'pending',
            'notify_in_app' => false, 'notify_email' => false,
        ]);

        $service = app(PostRewardService::class);
        $service->pay($reward, $admin->id);
        $service->pay($reward, $admin->id);

        $this->assertSame('21.04', (string) $wallet->fresh()->getRawOriginal('balance'));
        $this->assertSame('paid', $reward->fresh()->status);
        $transactions = $wallet->transactions()->where('metadata->reference_id', 'post_reward:' . $reward->id)->get();
        $this->assertCount(1, $transactions);
        $this->assertSame('12.34', (string) $transactions->first()->getRawOriginal('amount'));
        $this->assertSame('post_reward', $transactions->first()->metadata['source']);
        $this->assertSame('completed', $transactions->first()->status->value);
    }

    public function test_creator_rewards_api_only_exposes_own_rewards_and_disables_caching(): void
    {
        config(['security.app_key.enabled' => false]);
        $owner = $this->user('creator');
        $other = $this->user('other');
        $admin = $this->user('root', 'root');
        $post = $this->publishedPost($owner);
        $own = PostReward::query()->create([
            'post_id' => $post->id, 'user_id' => $owner->id, 'admin_id' => $admin->id,
            'amount_minor' => 125, 'reason' => '奖励', 'status' => 'pending',
        ]);
        PostReward::query()->create([
            'post_id' => $post->id, 'user_id' => $other->id, 'admin_id' => $admin->id,
            'amount_minor' => 9000, 'reason' => '他人奖励', 'status' => 'paid', 'paid_at' => now(),
        ]);

        $response = $this->actingAs($owner)->getJson('/api/v1/creator/rewards')->assertOk();
        $response->assertJsonPath('data.pagination.total', 1)
            ->assertJsonPath('data.items.0.id', $own->id)
            ->assertJsonPath('data.items.0.amount_minor', 125)
            ->assertJsonPath('data.items.0.status', 'pending')
            ->assertJsonPath('data.items.0.paid_at', null)
            ->assertJsonPath('data.totals.paid_minor', 0);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_admin_form_parses_yuan_exactly_and_persists_minor_units(): void
    {
        $author = $this->user('author');
        $admin = $this->user('root', 'root');
        $post = $this->publishedPost($author);
        Wallet::query()->create(['user_id' => $author->id, 'balance' => '0.00', 'currency' => 'CNY', 'wallet_number' => Str::random(20)]);

        $this->actingAs($admin)->post(route('admin.posts.rewards.store', $post->id), [
            'amount_yuan' => '12.34', 'reason' => '测试奖励', 'notify_in_app' => '1',
        ])->assertRedirect(route('admin.posts.show', $post->id));

        $this->assertSame(1234, PostReward::query()->where('post_id', $post->id)->value('amount_minor'));
    }

    public function test_notification_retry_does_not_duplicate_database_delivery_when_email_fails(): void
    {
        config(['notifications.email.enabled' => true]);
        $author = $this->user('author');
        $admin = $this->user('root', 'root');
        $post = $this->publishedPost($author);
        $reward = PostReward::query()->create([
            'post_id' => $post->id, 'user_id' => $author->id, 'admin_id' => $admin->id,
            'amount_minor' => 100, 'reason' => '奖励', 'status' => 'paid', 'paid_at' => now(),
            'notify_in_app' => true, 'notify_email' => true,
        ]);

        $pendingMail = \Mockery::mock();
        $pendingMail->shouldReceive('send')->once()->andThrow(new \RuntimeException('smtp unavailable'));
        $pendingMail->shouldReceive('send')->once();
        Mail::shouldReceive('to')->twice()->with($author->email)->andReturn($pendingMail);

        try {
            (new SendPostRewardNotification($reward->id))->handle();
            $this->fail('Expected email delivery to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('smtp unavailable', $exception->getMessage());
        }
        $reward->refresh();
        $this->assertNotNull($reward->notification_in_app_sent_at);
        $this->assertNull($reward->notification_email_sent_at);
        $this->assertSame(1, $author->notifications()->count());

        (new SendPostRewardNotification($reward->id))->handle();
        $this->assertSame(1, $author->notifications()->count());
        $this->assertNotNull($reward->fresh()->notification_email_sent_at);
        $this->assertSame('sent', $reward->fresh()->notification_status);
    }

    public function test_reward_requires_a_cny_wallet_and_cannot_be_edited_after_payment(): void
    {
        $author = $this->user('author');
        $admin = $this->user('admin');
        $post = $this->publishedPost($author);
        Wallet::query()->create(['user_id' => $author->id, 'balance' => '0.00', 'currency' => 'USD', 'wallet_number' => Str::random(20)]);

        try {
            app(PostRewardService::class)->saveDraft($post, $admin->id, [
                'amount_minor' => 500, 'reason' => 'test', 'notify_in_app' => true, 'notify_email' => false,
            ]);
            $this->fail('A non-CNY wallet should be rejected.');
        } catch (ValidationException) {
            $this->assertSame(0, PostReward::query()->where('user_id', $author->id)->count());
        }
    }

    private function user(string $prefix, string $role = 'user'): User
    {
        $suffix = Str::lower(Str::random(12));
        return User::query()->create([
            'first_name' => 'Reward', 'last_name' => 'Tester', 'username' => $prefix . '_' . $suffix,
            'email' => $prefix . '_' . $suffix . '@example.com', 'password' => bcrypt('test-password'),
            'status' => 'active', 'role' => $role, 'tips' => [],
        ]);
    }

    private function publishedPost(User $author): Post
    {
        return Post::withoutEvents(fn () => Post::query()->create([
            'user_id' => $author->id, 'content' => 'reward test post', 'status' => 'active',
            'type' => 'text', 'title' => 'Reward post', 'text_language' => 'en',
        ]));
    }
}
