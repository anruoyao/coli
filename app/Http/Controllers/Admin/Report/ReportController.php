<?php

namespace App\Http\Controllers\Admin\Report;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminReviews;
use Illuminate\Support\Facades\DB;
use App\Support\Views\Flash;
use App\Http\Controllers\Controller;

class ReportController extends Controller
{
    public function index()
    {
        $pending = Report::where('status', ReportStatus::PENDING)->count();
        $breached = Report::where('status', ReportStatus::PENDING)->where('due_at', '<', now())->count();
        $urgent = Report::where('status', ReportStatus::PENDING)->where('priority', 'urgent')->count();
        $reports = Report::with(['reporter', 'reportable'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')->orderByDesc('id')->paginate(10);

        return view('admin::reports.index.index', compact('reports', 'pending', 'breached', 'urgent'));
    }

    public function show($reportId)
    {
        $reportData = Report::with(['reporter', 'reportable'])->findOrFail($reportId);

        return view('admin::reports.show.index', [
            'reportData' => $reportData
        ]);
    }

    public function destroy(int $reportId)
    {
        DB::transaction(function () use ($reportId) {
            $report = Report::lockForUpdate()->findOrFail($reportId);
            abort_if(config('admin_operations.dual_review') && $report->status === ReportStatus::PENDING, 409, __('admin/reports.resolve_before_deleting'));
            AdminAudit::record('reports', 'deleted', 'report', $reportId, ['before' => $report->status->value]);
            $report->delete();
        }, 3);

        return redirect()->route('admin.reports.index')->with('flashMessage', (new Flash(content: __('admin/flash.report.deleted_success')))->get());
    }

    public function markAsIgnored(int $reportId, AdminReviews $reviews)
    {
        return $this->decide($reviews, $reportId, 'reject');
    }

    public function markAsProcessed(int $reportId, AdminReviews $reviews)
    {
        return $this->decide($reviews, $reportId, 'approve');
    }

    private function decide(AdminReviews $reviews, int $id, string $decision)
    {
        $applied = $reviews->submit('moderation', [
            'items' => ['report:'.$id], 'decision' => $decision,
            'level' => 1, 'category' => 'policy', 'reason' => 'Report detail decision',
        ]);

        return back()->with('admin_notice', __($applied ? 'admin/ops_ui.reviews.decision_recorded' : 'admin/ops_ui.reviews.submitted'));
    }
}
