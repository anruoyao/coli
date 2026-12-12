<?php

namespace App\Jobs\Notification;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/** Retained for jobs serialized before the periodic digest rollout. */
class SendNotificationDigestMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @param array<int> $batchIds */
    public function __construct(
        public int $notifiableId,
        public array $batchIds,
    ) {
    }

    public function handle(): void
    {
        // Pre-upgrade queued jobs are superseded by the calendar-period command.
    }
}
