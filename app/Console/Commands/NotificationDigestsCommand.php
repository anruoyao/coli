<?php

namespace App\Console\Commands;

use App\Jobs\Notification\SendPeriodicNotificationDigest;
use App\Models\NotificationBatch;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;

class NotificationDigestsCommand extends Command
{
    protected $signature = 'notifications:digest {--period=daily : daily or weekly}';

    protected $description = 'Queue notification digests for the last completed calendar period';

    public function handle(): int
    {
        $period = $this->option('period');
        if (! in_array($period, ['daily', 'weekly'], true)) {
            $this->error('The period must be daily or weekly.');

            return self::INVALID;
        }
        if (! config('notifications.email.enabled') || ! config('notifications.digest.enabled')) {
            return self::SUCCESS;
        }

        $end = $period === 'weekly' ? today()->startOfWeek(CarbonInterface::MONDAY) : today();
        $start = $period === 'weekly' ? $end->copy()->subWeek() : $end->copy()->subDay();
        $recipients = NotificationBatch::query()->select('notifiable_id')
            ->whereIn('type', config('notifications.digest.types'))
            ->where('source_time', '>=', $start)->where('source_time', '<', $end);

        User::query()->whereIn('id', $recipients)->select('id')->chunkById(200, function ($users) use ($start, $end, $period) {
            foreach ($users as $user) {
                SendPeriodicNotificationDigest::dispatch($user->id, $period, $start->toDateString(), $end->toDateString())
                    ->delay(now()->addSeconds(random_int(0, (int) config('notifications.digest.spread_seconds', 300))));
            }
        });

        return self::SUCCESS;
    }
}
