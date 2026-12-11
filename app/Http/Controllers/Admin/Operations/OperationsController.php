<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Enums\User\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AdminConfigChangeLog;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminList;
use App\Services\Admin\AdminPermissions;
use App\Services\Admin\AdminReviews;
use App\Services\Admin\SystemHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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

        return back()->with('admin_notice', $applied ? 'Permissions updated.' : 'Submitted for second review.');
    }

    public function reviews(AdminReviews $reviews)
    {
        return view('admin::operations.reviews', ['reviews' => $reviews->pending()]);
    }

    public function resolveReview(Request $request, int $id, AdminReviews $reviews)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $reviews->resolve($id, $data['decision'] === 'approve', $data['reason']);

        return back()->with('admin_notice', 'Review resolved.');
    }

    public function system(SystemHealth $system)
    {
        return view('admin::operations.system', $system->details());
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
