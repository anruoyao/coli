<?php

namespace App\Console\Commands\Analytics;

use App\Services\Analytics\CreatorAnalyticsAggregator;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class AggregateCreatorAnalytics extends Command
{
    protected $signature = 'analytics:aggregate {--date= : Date to aggregate in YYYY-MM-DD format (defaults to yesterday)}';

    protected $description = 'Aggregate creator daily analytics from recorded view and interaction events.';

    public function handle(CreatorAnalyticsAggregator $aggregator): int
    {
        try {
            $date = $this->option('date') ?: now()->subDay()->toDateString();
            $parsedDate = Carbon::createFromFormat('!Y-m-d', $date);
            if (! $parsedDate || $parsedDate->format('Y-m-d') !== $date) {
                throw new \InvalidArgumentException('Date must use YYYY-MM-DD format.');
            }
            $date = $parsedDate->toDateString();
            $result = $aggregator->aggregate($date);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Aggregated %s: %d posts, %d creators.',
            $result['date'], $result['post_rows'], $result['user_rows']
        ));

        return self::SUCCESS;
    }
}
