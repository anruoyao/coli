<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Services\Analytics\CreatorAnalyticsReport;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CreatorAnalyticsController extends Controller
{
    use SupportsApiResponses;

    private const CACHE_CONTROL = 'private, no-store';

    public function index(Request $request, CreatorAnalyticsReport $report): JsonResponse
    {
        $days = $this->days($request, 7);

        return $this->responseSuccess(['data' => $report->dashboard((int) $request->user()->id, $days)])
            ->header('Cache-Control', self::CACHE_CONTROL);
    }

    public function export(Request $request, CreatorAnalyticsReport $report): StreamedResponse
    {
        $days = $this->days($request, 30);
        $creatorId = (int) $request->user()->id;
        $rows = $report->daily($creatorId, $days);
        AdminAudit::record('creator_analytics', 'exported', 'user', $creatorId, ['days' => $days]);

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'w');
            $metrics = [...CreatorAnalyticsReport::COUNT_FIELDS, 'engagements', 'engagement_rate'];
            fputcsv($output, ['date', ...$metrics, 'data_status'], escape: '');
            foreach ($rows as $row) {
                // Only ISO dates, numeric values and fixed status strings; no spreadsheet formulas or user text.
                $values = array_map(fn ($metric) => $row['covered'] ? $row[$metric] : null, $metrics);
                fputcsv($output, [$row['date'], ...$values, $row['covered'] ? 'recorded' : 'missing'], escape: '');
            }
            fclose($output);
        }, 'creator-analytics.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => self::CACHE_CONTROL,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function days(Request $request, int $default): int
    {
        $query = $request->query();
        $days = array_key_exists('days', $query) ? $query['days'] : $default;
        abort_unless((is_string($days) || is_int($days)) && in_array((string) $days, ['7', '30', '90'], true), 422);

        return (int) $days;
    }
}
