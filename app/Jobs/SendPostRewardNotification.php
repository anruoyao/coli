<?php

namespace App\Jobs;

use App\Models\PostReward;
use App\Notifications\User\PostRewardReceivedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SendPostRewardNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(public readonly int $rewardId)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $reward = PostReward::query()->with(['user', 'post'])->find($this->rewardId);
        if (!$reward || $reward->status !== 'paid' || (!$reward->notify_in_app && !$reward->notify_email)) return;

        $notification = new PostRewardReceivedNotification($reward);
        $user = $reward->user;
        $inAppRequested = $reward->notify_in_app;
        $emailDeliveryAvailable = filled($user->email) && (bool) config('notifications.email.enabled');
        $emailRequested = $reward->notify_email && $emailDeliveryAvailable;
        if (!$inAppRequested && !$emailRequested) {
            throw new RuntimeException('No configured delivery channel for post reward notification.');
        }

        if ($inAppRequested) {
            DB::transaction(function () use ($notification, $user): void {
                $locked = PostReward::query()->lockForUpdate()->findOrFail($this->rewardId);
                if ($locked->notification_in_app_sent_at !== null || $locked->status !== 'paid') return;
                $locked->increment('notification_attempts');
                $user->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => $notification->databaseType(),
                    'data' => $notification->toDatabase($user),
                    'read_at' => null,
                ]);
                $locked->notification_in_app_sent_at = now();
                $locked->save();
            }, 3);
        }

        if ($emailRequested) {
            DB::transaction(function () use ($notification, $user): void {
                $locked = PostReward::query()->lockForUpdate()->findOrFail($this->rewardId);
                if ($locked->notification_email_sent_at !== null || $locked->status !== 'paid') return;
                $locked->increment('notification_attempts');
                // Hold the reward lock through send/commit to serialize retries and avoid a duplicate email.
                Mail::to($user->email)->send($notification->toMail($user));
                $locked->notification_email_sent_at = now();
                $locked->save();
            }, 3);
        }

        $reward->refresh();
        $allRequestedChannelsSent = (!$reward->notify_in_app || $reward->notification_in_app_sent_at !== null)
            && (!$reward->notify_email || ($emailDeliveryAvailable && $reward->notification_email_sent_at !== null));
        $reward->update([
            'notification_status' => $allRequestedChannelsSent ? 'sent' : 'failed',
            'notification_error' => $allRequestedChannelsSent ? null : 'Email notification is requested but no enabled recipient email channel is available.',
        ]);
    }

    public function failed(Throwable $exception): void
    {
        PostReward::query()->whereKey($this->rewardId)->update([
            'notification_status' => 'failed', 'notification_error' => mb_substr($exception->getMessage(), 0, 4000),
        ]);
    }
}
