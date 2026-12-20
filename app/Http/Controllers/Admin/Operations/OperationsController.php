<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Enums\User\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminConfigChangeLog;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminList;
use App\Services\Admin\AdminPermissions;
use App\Services\Admin\AdminReviews;
use App\Services\Admin\FailedQueueDiagnostics;
use App\Services\Admin\SystemHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function index()
    {
        return view('admin::operations.index');
    }

    public function permissions(AdminPermissions $permissions)
    {
        $roles = collect(UserRole::cases())->mapWithKeys(fn ($role) => [$role->value => $permissions->forRole($role)]);

        return view('admin::operations.permissions', compact('roles'));
    }

    public function savePermissions(Request $request, AdminReviews $reviews)
    {
        $permissions = array_keys(config('admin_operations.permissions'));
        $data = $request->validate([
            'role' => ['required', Rule::in(['admin', 'moderator'])],
            'permissions' => ['nullable', 'array'], 'permissions.*' => ['required', 'distinct', Rule::in($permissions)],
            'expected' => ['nullable', 'array'], 'expected.*' => ['required', 'distinct', Rule::in($permissions)],
        ]);

        $applied = $reviews->submit('permissions', [
            'role' => $data['role'],
            'permissions' => $data['permissions'] ?? [],
            'expected' => $data['expected'] ?? [],
        ]);

        return back()->with('admin_notice', $applied ? __('admin/ops_ui.permissions.updated') : __('admin/ops_ui.reviews.submitted'));
    }

    public function reviews(Request $request, AdminReviews $reviews)
    {
        $data = $request->validate(['filter' => ['nullable', 'string', Rule::in(AdminReviews::FILTERS)]]);
        $filter = $data['filter'] ?? 'all';

        return view('admin::operations.reviews', ['reviews' => $reviews->pending($request->user(), $filter), 'filter' => $filter]);
    }

    public function resolveReview(Request $request, int $id, AdminReviews $reviews)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $reviews->resolve($id, $data['decision'] === 'approve', $data['reason']);

        return back()->with('admin_notice', __('admin/ops_ui.reviews.decision_recorded'));
    }

    public function system(Request $request, SystemHealth $system, FailedQueueDiagnostics $diagnostics)
    {
        $includeFinance = $request->user()->can('admin.finance.view');
        $input = $request->query();
        $rules = [
            'queue' => ['nullable', 'string', 'regex:'.FailedQueueDiagnostics::NAME_PATTERN],
            'connection' => ['nullable', 'string', 'regex:'.FailedQueueDiagnostics::NAME_PATTERN],
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1970-01-01'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1970-01-01', 'before:9999-12-31'],
            'failed_page' => ['nullable', 'integer', 'min:1', 'max:'.FailedQueueDiagnostics::PAGE_LIMIT],
            'failed_job' => ['nullable', 'integer', 'min:1'],
        ];
        if (isset($input['from']) && $input['from'] !== '') {
            $rules['to'][] = 'after_or_equal:from';
        }
        if ($includeFinance) {
            $rules['webhook_page'] = ['nullable', 'integer', 'min:1', 'max:'.FailedQueueDiagnostics::PAGE_LIMIT];
        }
        $validator = Validator::make($input, $rules, [
            'to.after_or_equal' => __('admin/system.date_order'),
        ], __('admin/system.filters'));
        $filterErrors = $validator->errors();
        $filters = array_filter(Arr::only($input, ['queue', 'connection', 'from', 'to']),
            fn ($value, $field) => ! $filterErrors->has($field) && is_string($value) && $value !== '', ARRAY_FILTER_USE_BOTH);
        $failedPage = $filterErrors->has('failed_page') ? 1 : (int) (($input['failed_page'] ?? null) ?: 1);
        $webhookPage = ! $includeFinance || $filterErrors->has('webhook_page') ? 1 : (int) (($input['webhook_page'] ?? null) ?: 1);

        $failed = $filterErrors->isEmpty()
            ? $diagnostics->inspect($filters, $failedPage, filled($input['failed_job'] ?? null) ? (int) $input['failed_job'] : null)
            : null;
        $context = $filters + ($failedPage > 1 ? ['failed_page' => $failedPage] : [])
            + ($webhookPage > 1 ? ['webhook_page' => $webhookPage] : []);

        $health = $system->details($includeFinance, $webhookPage);
        if ($failed['jobs'] ?? null) {
            $failed['jobs']->appends($context)->fragment('failed-jobs');
        }
        if ($health['webhooks']) {
            $health['webhooks']->appends($context)->fragment('webhook-deliveries');
            if ($webhookPage >= FailedQueueDiagnostics::PAGE_LIMIT) {
                $health['webhooks']->hasMorePagesWhen(false);
            }
        }

        return response()->view('admin::operations.system', $health + compact('failed', 'filters', 'filterErrors', 'context', 'includeFinance'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function audit(Request $request)
    {
        [$query, $filters] = $this->auditQuery($request);
        $logs = $query->latest('id')->paginate(30)->appends($filters + ['filters' => 'apply']);

        return view('admin::operations.audit', compact('logs', 'filters'));
    }

    public function exportAudit(Request $request)
    {
        [$query, $filters] = $this->auditQuery($request);
        // Capture the current upper bound before the export itself is logged.
        $query->where('id', '<=', AdminConfigChangeLog::max('id') ?? 0);
        AdminAudit::record('audit', 'exported', changes: $filters);

        return AdminList::csv('admin-audit.csv', ['ID', 'Created at', 'Admin ID', 'Area', 'Action', 'Subject type', 'Subject ID', 'IP', 'Details'],
            $query->lazyByIdDesc()->map(fn ($log) => [$log->id, $log->created_at, $log->admin_id, $log->config_key,
                $log->action, $log->subject_type, $log->subject_id, $log->ip_address,
                json_encode($log->changes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]));
    }

    public function theme(Request $request)
    {
        $data = $request->validate(['theme' => ['required', Rule::in(['light', 'dark'])]]);
        $request->session()->put('admin.theme', $data['theme']);

        return back();
    }

    private function auditQuery(Request $request): array
    {
        $filters = AdminList::filters($request, 'audit', [
            'area' => ['nullable', 'string', 'max:100'], 'action' => ['nullable', 'string', 'max:50'],
            'admin_id' => ['nullable', 'integer', 'min:1'],
            'subject_type' => ['nullable', 'string', 'max:30'], 'subject_id' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $query = AdminConfigChangeLog::with('admin:id,username');
        foreach (['area' => 'config_key', 'action' => 'action', 'admin_id' => 'admin_id', 'subject_type' => 'subject_type', 'subject_id' => 'subject_id'] as $key => $column) {
            $query->when($filters[$key] ?? null, fn ($query, $value) => $query->where($column, $value));
        }
        $query->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<', Carbon::parse($to)->addDay()->toDateString()));

        return [$query, $filters];
    }
}
