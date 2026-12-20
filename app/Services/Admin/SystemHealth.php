<?php

namespace App\Services\Admin;

use App\Services\Sitemap\SitemapService;
use App\Settings\SeoSettings;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class SystemHealth
{
    public function __construct(private FailedQueueDiagnostics $failedQueue) {}

    public function queues(): Collection
    {
        $connection = config('queue.default');
        $settings = config('queue.connections.'.$connection, []);
        $default = $settings['queue'] ?? 'default';
        $driver = $settings['driver'] ?? '';
        if ($driver === 'database') {
            $rows = $this->probe(fn () => DB::connection($settings['connection'] ?? null)->table($settings['table'] ?? 'jobs')
                ->select('queue')->selectRaw('SUM(CASE WHEN reserved_at IS NULL THEN 1 ELSE 0 END) AS waiting')
                ->selectRaw('SUM(CASE WHEN reserved_at IS NULL THEN 0 ELSE 1 END) AS reserved')->groupBy('queue')->get());

            if ($rows === null || $rows->isEmpty()) {
                return collect([['name' => $default, 'waiting' => $rows === null ? null : 0, 'reserved' => $rows === null ? null : 0]]);
            }

            return $rows->map(fn ($row) => ['name' => $row->queue, 'waiting' => (int) $row->waiting, 'reserved' => (int) $row->reserved]);
        }
        if ($driver !== 'redis') {
            $waiting = $driver === 'sync' ? 0 : null;

            return collect([['name' => $default, 'waiting' => $waiting, 'reserved' => $waiting]]);
        }

        $queues = collect(config('horizon.defaults', []))->filter(fn ($worker) => ($worker['connection'] ?? null) === $connection)
            ->pluck('queue')->flatten()->prepend($default)->unique()->values();

        $redis = $this->probe(fn () => Redis::connection($settings['connection'] ?? null));

        return $queues->map(function ($queue) use ($redis) {
            $counts = $redis === null ? null : $this->probe(function () use ($queue, $redis) {
                $key = 'queues:'.$queue;
                $ready = $redis->llen($key);
                $delayed = $redis->zcard($key.':delayed');
                $reserved = $redis->zcard($key.':reserved');

                return is_int($ready) && is_int($delayed) && is_int($reserved)
                    ? ['waiting' => $ready + $delayed, 'reserved' => $reserved]
                    : null;
            });

            return ['name' => $queue] + ($counts ?? ['waiting' => null, 'reserved' => null]);
        });
    }

    public function failedJobs(): ?Builder
    {
        return $this->failedQueue->query();
    }

    public function details(bool $includeFinance, int $webhookPage): array
    {
        $redis = $this->probe(fn () => (bool) Redis::ping()) ?? false;
        $cache = $this->probe(function () {
            // A missing key is a successful read. The health page never writes a probe key.
            Cache::get('admin:system:read-probe');

            return true;
        }) ?? false;
        $database = $this->probe(fn () => DB::connection()->selectOne('SELECT 1 AS reachable') !== null) ?? false;
        $seo = $this->probe(function () {
            $settings = app(SeoSettings::class);

            return [
                'enabled' => $settings->enabled,
                'generated' => $settings->last_generated_at,
                'urls' => array_sum($settings->last_stats ?: []),
                'cached' => $this->probe(fn () => Cache::has(SitemapService::CACHE_INDEX)),
                'indexnow' => filled($settings->indexnow_key),
                'lastSubmission' => $settings->bing_last_pinged_at,
            ];
        });

        $analytics = $this->probe(function () {
            $run = DB::table('analytics_aggregation_runs')->orderByDesc('aggregated_at')->first(['date', 'aggregated_at']);

            return [
                'date' => $run?->date,
                'aggregated_at' => $run?->aggregated_at,
                'delay_seconds' => $run ? max(0, Carbon::parse($run->aggregated_at)->diffInSeconds(now())) : null,
            ];
        });

        $connection = config('queue.default');
        $driver = config('queue.connections.'.$connection.'.driver');
        $queues = $this->queues();
        $queueState = match (true) {
            $driver === 'sync' => 'sync',
            ! in_array($driver, ['database', 'redis'], true) => 'unsupported',
            $queues->every(fn ($queue) => $queue['waiting'] === null) => 'unavailable',
            $queues->contains(fn ($queue) => $queue['waiting'] === null) => 'partial',
            default => 'available',
        };

        return [
            'analytics' => $analytics,
            'queues' => $queues, 'queueConnection' => $connection, 'queueState' => $queueState,
            'cache' => $cache, 'redis' => $redis, 'database' => $database, 'seo' => $seo,
            'space' => collect(['storage' => storage_path(), 'public' => public_path()])
                ->map(fn ($path) => ['free' => @disk_free_space($path), 'total' => @disk_total_space($path)]),
            'webhooks' => $includeFinance ? $this->probe(fn () => DB::table('webhook_delivery_summaries')
                ->where('minute', '>=', now()->subDays(7))->orderByDesc('minute')->orderBy('provider')->orderBy('http_status')
                ->simplePaginate(20, ['minute', 'provider', 'http_status', 'deliveries'], 'webhook_page', $webhookPage)) : null,
        ];
    }

    public function probe(callable $check): mixed
    {
        try {
            return $check();
        } catch (Throwable) {
            return null;
        }
    }
}
