<?php

namespace Tests\Feature\Notify;

use App\Enums\NotificationType;
use App\Models\PushSubscription;
use App\Services\Notification\NotificationPreferences;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class PushSubscriptionTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false]);
    }

    public function test_subscriptions_are_unique_per_user_and_endpoint(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);
        $payload = ['endpoint' => 'https://push.example.test/subscription/one', 'keys' => ['p256dh' => 'public-key', 'auth' => 'auth-token']];

        $this->postJson('/api/notifications/push/subscriptions', $payload)->assertOk();
        $this->postJson('/api/notifications/push/subscriptions', $payload + ['userAgent' => 'test'])->assertOk();

        $this->assertSame(1, PushSubscription::where('user_id', $user->id)->count());
    }

    public function test_push_preferences_control_notification_delivery_categories(): void
    {
        $user = $this->makeUser();
        $settings = $this->attachNotificationSettings($user, NotificationType::PUSH, ['reactions' => false, 'mentions' => true]);

        $this->assertFalse(NotificationPreferences::allows($settings, 'post.reacted'));
        $this->assertTrue(NotificationPreferences::allows($settings, 'post.mentioned'));

        $emailSettings = $this->attachNotificationSettings($user, NotificationType::EMAIL, ['reactions' => false, 'comments' => true]);
        $this->assertFalse(NotificationPreferences::allows($emailSettings, 'post.reacted'));
        $this->assertTrue(NotificationPreferences::allows($emailSettings, 'post.commented'));
    }
}
