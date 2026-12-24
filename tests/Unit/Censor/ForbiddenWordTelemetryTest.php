<?php

declare(strict_types=1);

namespace Tests\Unit\Censor;

use App\Services\Censor\ForbiddenWordDecision;
use App\Services\Censor\ForbiddenWordTelemetry;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ForbiddenWordTelemetryTest extends TestCase
{
    public function test_observe_matches_increment_privacy_safe_aggregates(): void
    {
        config(['moderation.forbidden_words.cache_store' => 'array']);
        Cache::store('array')->flush();

        app(ForbiddenWordTelemetry::class)->recordObserveScan(
            new ForbiddenWordDecision(true, false, [14], '42', 'observe'),
            'api_create',
            7,
        );

        $prefix = 'moderation:forbidden:observe:'.now()->format('Ymd').':api_create:v42';
        self::assertSame(1, Cache::store('array')->get($prefix.':scans'));
        self::assertSame(1, Cache::store('array')->get($prefix.':matched_scans'));
        self::assertSame(7, Cache::store('array')->get($prefix.':scan_duration_ms_sum'));
        self::assertSame(1, Cache::store('array')->get($prefix.':rule:14:count'));
        self::assertSame(7, Cache::store('array')->get($prefix.':rule:14:duration_ms_sum'));
        self::assertFalse(Cache::store('array')->has($prefix.':content'));

        $summary = app(ForbiddenWordTelemetry::class)->todaySummary(42);
        self::assertSame(1, $summary['scans']);
        self::assertSame(1, $summary['matched_scans']);
        self::assertSame(7, $summary['duration_ms_sum']);
        self::assertSame(7.0, $summary['average_ms']);
    }
}
