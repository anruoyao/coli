<?php

namespace Tests\Feature\Notify;

use App\Enums\NotificationType;
use App\Jobs\Notification\SendPeriodicNotificationDigest;
use App\Models\NotificationBatch;
use App\Models\NotificationDigest;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class NotificationDigestCommandTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    public function test_daily_digest_command_creates_one_digest_and_job_when_repeated(): void
    {
        Queue::fake();
        config(['notifications.email.enabled' => true, 'notifications.digest.enabled' => true]);
        $recipient = $this->makeUser();
        $actor = $this->makeUser();
        $this->attachNotificationSettings($recipient, NotificationType::EMAIL, ['reactions' => true]);
        NotificationBatch::create([
            'notifiable_id' => $recipient->id, 'actor_id' => $actor->id,
            'entity_type' => 'post', 'entity_id' => 501, 'type' => 'post.reacted',
            'meta' => ['reaction' => 'heart'], 'source_time' => today()->subHour(),
        ]);

        $this->artisan('notifications:digest --period=daily')->assertSuccessful();
        $this->artisan('notifications:digest --period=daily')->assertSuccessful();

        $this->assertSame(1, NotificationDigest::where('user_id', $recipient->id)->count());
        Queue::assertPushed(SendPeriodicNotificationDigest::class, 1);
    }

    public function test_digest_skips_reactions_when_email_preference_is_disabled(): void
    {
        Mail::fake();
        config(['notifications.email.enabled' => true, 'notifications.digest.enabled' => true]);
        $recipient = $this->makeUser();
        $actor = $this->makeUser();
        $this->attachNotificationSettings($recipient, NotificationType::EMAIL, ['reactions' => false]);
        $start = today()->subDay();
        NotificationBatch::create([
            'notifiable_id' => $recipient->id, 'actor_id' => $actor->id,
            'entity_type' => 'post', 'entity_id' => 501, 'type' => 'post.reacted',
            'meta' => ['reaction' => 'heart'], 'source_time' => $start->copy()->addHour(),
        ]);

        (new SendPeriodicNotificationDigest($recipient->id, 'daily', $start->toDateString(), today()->toDateString()))->handle();

        Mail::assertNothingOutgoing();
    }

}
