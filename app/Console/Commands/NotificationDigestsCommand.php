<?php

namespace App\Console\Commands;

use App\Jobs\Notification\SendPeriodicNotificationDigest;
use App\Models\NotificationBatch;
use App\Models\NotificationDigest;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;
use Throwable;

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
                $this->dispatchDigest($user->id, $period, $start, $end);
            }
        });

        NotificationDigest::query()->where('period', $period)
            ->where('date', '>=', today()->subDays(30))
            ->where(function ($query) {
                $query->where('status', 'failed')
                    ->orWhere(fn ($query) => $query->where('status', 'queued')->where('updated_at', '<', now()->subMinutes(15)));
            })->orderBy('id')->chunkById(200, function ($digests) use ($period) {
                foreach ($digests as $digest) {
                    $start = $digest->date->copy()->startOfDay();
                    $end = $period === 'weekly' ? $start->copy()->addWeek() : $start->copy()->addDay();
                    $this->dispatchDigest($digest->user_id, $period, $start, $end);
                }
            });

        return self::SUCCESS;
    }

    private function dispatchDigest(int $userId, string $period, CarbonInterface $start, CarbonInterface $end): void
    {
        $key = ['user_id' => $userId, 'period' => $period, 'date' => $start->toDateString()];
        $digest = NotificationDigest::firstOrCreate($key, ['payload' => [], 'status' => 'queued']);

        if (! $digest->wasRecentlyCreated) {
            $claimed = NotificationDigest::whereKey($digest->id)->where(function ($query) {
                $query->where('status', 'failed')
                    ->orWhere(fn ($query) => $query->where('status', 'queued')->where('updated_at', '<', now()->subMinutes(15)));
            })->update(['status' => 'queued']);
            if (! $claimed) {
                return;
            }
        }

        try {
            SendPeriodicNotificationDigest::dispatch($userId, $period, $start->toDateString(), $end->toDateString())
                ->delay(now()->addSeconds(random_int(0, (int) config('notifications.digest.spread_seconds', 300))));
        } catch (Throwable $exception) {
            NotificationDigest::whereKey($digest->id)->update(['status' => 'failed']);

            throw $exception;
        }
    }
}
