<?php

namespace App\Services\Admin;

use App\Services\Sitemap\SitemapService;
use App\Settings\SeoSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Throwable;

class SystemHealth
{
    public function queues(): Collection
    {
        $connection = config('queue.default');
        $settings = config('queue.connections.'.$connection, []);
        $default = $settings['queue'] ?? 'default';
        $driver = $settings['driver'] ?? '';
        if ($driver === 'database') {
            $rows = $this->probe(fn () => DB::connection($settings['connection'])->table($settings['table'])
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

        $queues = collect(config('horizon.defaults', []))->filter(fn ($worker) => $worker['connection'] === $connection)
            ->pluck('queue')->flatten()->prepend($default)->unique()->values();

        return $queues->map(function ($queue) use ($settings) {
            $counts = $this->probe(function () use ($queue, $settings) {
                $redis = Redis::connection($settings['connection']);
                $key = 'queues:'.$queue;

                return [
                    'waiting' => $redis->llen($key) + $redis->zcard($key.':delayed'),
                    'reserved' => $redis->zcard($key.':reserved'),
                ];
            });

            return ['name' => $queue] + ($counts ?? ['waiting' => null, 'reserved' => null]);
        });
    }

    public function failedJobs()
    {
        if (! in_array(config('queue.failed.driver'), ['database', 'database-uuids'], true)) {
            return null;
        }

        return DB::connection(config('queue.failed.database'))->table(config('queue.failed.table'));
    }

    public function details(): array
    {
        $redis = $this->probe(fn () => (bool) Redis::ping()) ?? false;
        $cache = $this->probe(function () {
            $key = 'admin:health:'.Str::uuid();
            try {
                return Cache::put($key, true, 15) && Cache::get($key) === true;
            } finally {
                Cache::forget($key);
            }
        }) ?? false;
        $seo = $this->probe(function () {
            $settings = app(SeoSettings::class);

            return [
                'enabled' => $settings->enabled,
                'generated' => $settings->last_generated_at,
                'urls' => array_sum($settings->last_stats ?: []),
                'cached' => Cache::has(SitemapService::CACHE_INDEX),
                'indexnow' => filled($settings->indexnow_key),
                'lastSubmission' => $settings->bing_last_pinged_at,
            ];
        });

        $analytics = $this->probe(function () {
            $run = DB::table('analytics_aggregation_runs')->orderByDesc('aggregated_at')->first();

            return [
                'date' => $run?->date,
                'aggregated_at' => $run?->aggregated_at,
                'delay_seconds' => $run ? max(0, now()->diffInSeconds(\Illuminate\Support\Carbon::parse($run->aggregated_at))) : null,
            ];
        });

        return [
            'analytics' => $analytics,
            'queues' => $this->queues(), 'cache' => $cache, 'redis' => $redis, 'seo' => $seo,
            'space' => collect(['Application storage' => storage_path(), 'Public assets' => public_path()])
                ->map(fn ($path) => ['free' => @disk_free_space($path), 'total' => @disk_total_space($path)]),
            'failedJobs' => $this->probe(fn () => $this->failedJobs()?->latest('failed_at')->orderByDesc('id')
                ->simplePaginate(20, ['id', 'uuid', 'connection', 'queue', 'failed_at'], 'failed_page')->withQueryString()),
            'webhooks' => DB::table('webhook_delivery_summaries')->where('minute', '>=', now()->subDays(7))
                ->orderByDesc('minute')->orderBy('provider')->orderBy('http_status')->simplePaginate(20, ['*'], 'webhook_page')->withQueryString(),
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
