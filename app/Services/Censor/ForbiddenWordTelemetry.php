<?php

declare(strict_types=1);

namespace App\Services\Censor;

use Illuminate\Support\Facades\Cache;

final class ForbiddenWordTelemetry
{
    private const ENTRYPOINTS = [
        'api_create',
        'api_update',
        'scheduled_publish',
        'video_processing',
        'audio_processing',
    ];

    public function recordObserveScan(ForbiddenWordDecision $decision, string $entrypoint, int $durationMs): void
    {
        if ($decision->mode !== 'observe') {
            return;
        }

        $entrypoint = substr((string) preg_replace('/[^a-z0-9_]/', '_', strtolower($entrypoint)), 0, 32);
        $expiresAt = now()->addDays(14);
        $store = Cache::store(config('moderation.forbidden_words.cache_store', 'redis'));
        $durationMs = max(0, $durationMs);

        $prefix = implode(':', [
            'moderation',
            'forbidden',
            'observe',
            now()->format('Ymd'),
            $entrypoint,
            'v'.$decision->version,
        ]);

        $this->incrementWithExpiry($store, $prefix.':scans', 1, $expiresAt);
        $this->incrementWithExpiry($store, $prefix.':scan_duration_ms_sum', $durationMs, $expiresAt);
        if ($decision->matched) {
            $this->incrementWithExpiry($store, $prefix.':matched_scans', 1, $expiresAt);
        }

        // Bound Redis writes even when a long text matches a very large rule set.
        foreach (array_slice($decision->ruleIds, 0, 25) as $ruleId) {
            $ruleKey = $prefix.':rule:'.rawurlencode((string) $ruleId);
            $this->incrementWithExpiry($store, $ruleKey.':count', 1, $expiresAt);
            $this->incrementWithExpiry($store, $ruleKey.':duration_ms_sum', $durationMs, $expiresAt);
        }
    }

    /** @return array{scans: int, matched_scans: int, duration_ms_sum: int, average_ms: float, entrypoints: array<string, array{scans: int, matched_scans: int, duration_ms_sum: int}>} */
    public function todaySummary(int $version): array
    {
        $store = Cache::store(config('moderation.forbidden_words.cache_store', 'redis'));
        $day = now()->format('Ymd');
        $summary = ['scans' => 0, 'matched_scans' => 0, 'duration_ms_sum' => 0, 'average_ms' => 0.0, 'entrypoints' => []];

        foreach (self::ENTRYPOINTS as $entrypoint) {
            $prefix = "moderation:forbidden:observe:{$day}:{$entrypoint}:v{$version}";
            $stats = [
                'scans' => (int) $store->get($prefix.':scans', 0),
                'matched_scans' => (int) $store->get($prefix.':matched_scans', 0),
                'duration_ms_sum' => (int) $store->get($prefix.':scan_duration_ms_sum', 0),
            ];
            $summary['entrypoints'][$entrypoint] = $stats;
            $summary['scans'] += $stats['scans'];
            $summary['matched_scans'] += $stats['matched_scans'];
            $summary['duration_ms_sum'] += $stats['duration_ms_sum'];
        }

        $summary['average_ms'] = $summary['scans'] > 0
            ? round($summary['duration_ms_sum'] / $summary['scans'], 2)
            : 0.0;

        return $summary;
    }

    private function incrementWithExpiry(\Illuminate\Cache\Repository $store, string $key, int $amount, \DateTimeInterface $expiresAt): void
    {
        if (! $store->add($key, $amount, $expiresAt)) {
            $store->increment($key, $amount);
        }
    }
}
