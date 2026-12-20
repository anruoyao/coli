<?php

namespace App\Http\Controllers\Admin\Operations;

use App\Enums\User\UserStatus;
use App\Http\Controllers\Controller;
use App\Services\Admin\AccountOperations;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminList;
use App\Services\Admin\AdminReviews;
use App\Services\Admin\UserOverview;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserOverviewController extends Controller
{
    public function __construct(private UserOverview $overview) {}

    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $users = $this->overview->users($filters)->latest('id')->paginate(20)->appends($filters + ['filters' => 'apply']);

        return view('admin::users.index.index', compact('users', 'filters'));
    }

    public function show(Request $request, int $userId)
    {
        $section = $request->validate([
            'section' => ['nullable', Rule::in(['posts', 'collections', 'finance', 'reports', 'devices', 'history', 'appeals'])],
        ])['section'] ?? 'posts';

        return view('admin::operations.user', $this->overview->detail($userId, $section));
    }

    public function changeStatus(Request $request, AdminReviews $reviews)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:50'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
            'decision' => ['required', Rule::in(['ban', 'unban'])],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $data['ids'] = array_map('intval', $data['ids']);
        abort_if(in_array($request->user()->id, $data['ids'], true), 403);

        return back()->with('admin_notice', __($reviews->submit('account_status', $data)
            ? 'admin/ops_ui.users.status_updated' : 'admin/ops_ui.reviews.submitted'));
    }

    public function openAppeal(Request $request, int $userId, AccountOperations $accounts)
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $accounts->openAppeal($userId, $data['message']);

        return back()->with('admin_notice', __('admin/ops_ui.user_appeals.recorded'));
    }

    public function resolveAppeal(Request $request, int $userId, int $appealId, AdminReviews $reviews)
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['accepted', 'rejected'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return back()->with('admin_notice', __($reviews->submit('appeal', $data + ['user' => $userId, 'id' => $appealId])
            ? 'admin/ops_ui.user_appeals.resolved' : 'admin/ops_ui.reviews.submitted'));
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        AdminAudit::record('users', 'exported', changes: ['type' => $filters['type'] ?? null, 'status' => $filters['status'] ?? null]);
        $rows = $this->overview->users($filters)->select('id', 'username', 'type', 'status', 'created_at')->lazyById();

        return AdminList::csv('users.csv', ['ID', 'Username', 'Type', 'Status', 'Registered'], $rows->map(fn ($user) => [
            $user->id, $user->username, $user->type->value, $user->status->value, $user->getRawOriginal('created_at'),
        ]));
    }

    private function filters(Request $request): array
    {
        return AdminList::filters($request, 'users', [
            'type' => ['nullable', Rule::in(['all', 'author', 'reader'])],
            'status' => ['nullable', Rule::in([UserStatus::ACTIVE->value, UserStatus::BLOCKED->value, UserStatus::SUSPENDED->value])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
    }
}
