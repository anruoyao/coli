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
        $reports = Report::with(['reporter', 'reportable'])->latest()->paginate(10);

        return view('admin::reports.index.index', [
            'reports' => $reports
        ]);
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
            abort_if(config('admin_operations.dual_review') && $report->status === ReportStatus::PENDING, 409, 'Resolve the report in the moderation workbench before deleting it.');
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

        return back()->with('admin_notice', $applied ? 'Decision recorded.' : 'Submitted for second review.');
    }
}
