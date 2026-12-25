<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\PostReward;
use App\Notifications\User\PostRewardReceivedNotification;
use Tests\TestCase;

class PostRewardNotificationTest extends TestCase
{
    public function test_channels_follow_the_admin_notification_choices(): void
    {
        config(['notifications.email.enabled' => true]);
        $recipient = (object) ['email' => 'creator@example.com', 'name' => 'Creator'];
        $reward = new PostReward(['notify_in_app' => true, 'notify_email' => false]);
        $this->assertSame(['database'], (new PostRewardReceivedNotification($reward))->via($recipient));

        $reward = new PostReward(['notify_in_app' => false, 'notify_email' => true]);
        $this->assertSame(['mail'], (new PostRewardReceivedNotification($reward))->via($recipient));

        $recipient->email = null;
        $this->assertSame([], (new PostRewardReceivedNotification($reward))->via($recipient));
    }
}
