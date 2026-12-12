<?php

namespace App\Jobs\Notification;

use App\Mail\DigestMail;
use App\Models\NotificationBatch;
use App\Models\NotificationDigest;
use App\Models\User;
use App\Services\Notification\DigestPayloadBuilder;
use App\Services\Notification\NotificationPreferences;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendPeriodicNotificationDigest implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public int $userId,
        public string $period,
        public string $start,
        public string $end,
    ) {}

    public function handle(): void
    {
        if (! config('notifications.email.enabled') || ! config('notifications.digest.enabled')) {
            NotificationDigest::where(['user_id' => $this->userId, 'period' => $this->period, 'date' => $this->start])->update(['status' => 'skipped']);
            return;
        }

        $user = User::with('emailNotificationSettings')->find($this->userId);
        if (! $user?->emailNotificationSettings || ! $user->routeNotificationFor('mail')) {
            NotificationDigest::where(['user_id' => $this->userId, 'period' => $this->period, 'date' => $this->start])->update(['status' => 'skipped']);
            return;
        }

        $key = ['user_id' => $this->userId, 'period' => $this->period, 'date' => $this->start];
        if (NotificationDigest::where($key)->where('status', 'sent')->exists()) {
            return;
        }

        $batches = NotificationBatch::where('notifiable_id', $user->id)
            ->whereIn('type', config('notifications.digest.types'))
            ->where('source_time', '>=', $this->start)->where('source_time', '<', $this->end)
            ->latest('source_time')->get()
            ->filter(fn ($batch) => NotificationPreferences::allows($user->emailNotificationSettings, $batch->type));
        if ($batches->isEmpty()) {
            NotificationDigest::where($key)->update(['status' => 'skipped']);
            return;
        }

        $payload = (new DigestPayloadBuilder($user, $batches, $this->period))->build();
        if (empty($payload['sections']) && empty($payload['followers']) && empty($payload['follow_requests'])) {
            NotificationDigest::where($key)->update(['status' => 'skipped']);
            return;
        }

        $digest = NotificationDigest::firstOrCreate($key, ['payload' => $payload, 'status' => 'pending']);
        $claimed = NotificationDigest::whereKey($digest->id)->where(function ($query) {
            $query->whereIn('status', ['queued', 'pending', 'failed'])
                ->orWhere(fn ($query) => $query->where('status', 'sending')->where('updated_at', '<', now()->subMinutes(30)));
        })->update(['status' => 'sending', 'payload' => $payload]);
        if (! $claimed) {
            return;
        }

        try {
            Mail::to($user->routeNotificationFor('mail'))->locale($payload['locale'])
                ->send(new DigestMail($payload['subject'], ['user' => $user, 'payload' => $payload]));
        } catch (Throwable $exception) {
            $digest->update(['status' => 'failed']);

            throw $exception;
        }

        // Leave an interrupted delivery in 'sending' for inspection instead of resending blindly.
        $digest->update(['status' => 'sent']);
    }
}
