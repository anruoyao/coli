<?php

namespace App\Services\Feedback;

use App\Models\Report;
use App\Models\User;

class ReportPriorityAssigner
{
    public function assign(Report $report, User $reporter): void
    {
        $type = $report->getRawOriginal('type') ?: $report->type->value;
        $reasonIndex = (int) $report->reason_index;
        $criticalReasons = $type === 'user' ? [5, 9] : [3, 6, 9];
        $highReasons = $type === 'user' ? [0, 1, 6, 7, 8] : [0, 1, 2, 4];
        $trustedReporter = $this->hasTrustedReportHistory($reporter);

        $priority = match (true) {
            in_array($reasonIndex, $criticalReasons, true) && $trustedReporter => 'urgent',
            in_array($reasonIndex, $criticalReasons, true) => 'high',
            in_array($reasonIndex, $highReasons, true) && $trustedReporter => 'high',
            in_array($reasonIndex, $highReasons, true) => 'normal',
            $trustedReporter => 'normal',
            default => 'low',
        };

        $hours = (int) config('security.report_sla_hours.'.$priority, 48);
        $report->forceFill([
            'priority' => $priority,
            'due_at' => now()->addHours($hours),
        ])->save();
    }

    private function hasTrustedReportHistory(User $reporter): bool
    {
        if ($reporter->verified) {
            return true;
        }

        $history = Report::query()->where('reporter_id', $reporter->id)
            ->whereIn('status', ['processed', 'ignored'])
            ->selectRaw("SUM(CASE WHEN status = 'processed' THEN 1 ELSE 0 END) AS accepted, COUNT(*) AS total")
            ->first();

        return (int) $history->total >= 3 && ((int) $history->accepted / (int) $history->total) >= 0.75;
    }
}
