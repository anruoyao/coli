<?php

namespace App\Jobs\Notification;

use App\Models\NotificationBatch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Carbon;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Sends old queued digest batches through the calendar-period delivery path. */
class SendNotificationDigestMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @param array<int> $batchIds */
    public function __construct(public int $notifiableId, public array $batchIds) {}

    public function handle(): void
    {
        $dates = NotificationBatch::query()->whereIn('id', $this->batchIds)
            ->pluck('source_time')->map(fn ($time) => Carbon::parse($time)->toDateString())->unique();

        foreach ($dates as $date) {
            $start = Carbon::parse($date)->startOfDay();
            SendPeriodicNotificationDigest::dispatch(
                $this->notifiableId,
                'daily',
                $start->toDateString(),
                $start->copy()->addDay()->toDateString(),
            );
        }
    }
}
