<?php

namespace App\Http\Controllers\Admin\Appeals;

use App\Http\Controllers\Controller;
use App\Models\AppealTicket;
use App\Models\User;
use App\Services\Admin\AccountOperations;
use App\Services\Appeals\AppealTicketService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppealTicketController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['status' => ['nullable', 'string', Rule::in(['active', 'open', 'reviewing', 'closed'])]]);
        $status = $data['status'] ?? null;
        $counts = AppealTicket::query()->selectRaw("SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) AS open, SUM(CASE WHEN status = 'reviewing' THEN 1 ELSE 0 END) AS reviewing, SUM(CASE WHEN status IN ('resolved', 'rejected') THEN 1 ELSE 0 END) AS closed")->first();
        $query = AppealTicket::with(['user:id,username', 'assignee:id,username']);
        match ($status) {
            'active' => $query->whereIn('status', ['open', 'reviewing']),
            'closed' => $query->whereIn('status', ['resolved', 'rejected']),
            'open', 'reviewing' => $query->where('status', $status),
            default => null,
        };
        $tickets = $query
            ->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'reviewing' THEN 1 ELSE 2 END")
            ->orderBy('created_at')->orderBy('id')->paginate(30)->appends($status ? ['status' => $status] : []);

        return view('admin::appeals.index', compact('tickets', 'counts', 'status'));
    }

    public function show(string $uuid)
    {
        $ticket = AppealTicket::with(['user', 'assignee', 'messages.sender'])->where('uuid', $uuid)->firstOrFail();
        $staff = User::query()->whereIn('role', ['root', 'admin', 'moderator'])->orderBy('username')->get(['id', 'username']);

        return view('admin::appeals.show', compact('ticket', 'staff'));
    }

    public function assign(Request $request, string $uuid, AppealTicketService $tickets)
    {
        $data = $request->validate([
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        $ticket = AppealTicket::where('uuid', $uuid)->firstOrFail();
        $tickets->assign($ticket, isset($data['assignee_id']) ? (int) $data['assignee_id'] : null);

        return back()->with('admin_notice', __('admin/ops_ui.appeals.assignment_saved'));
    }

    public function reply(Request $request, string $uuid, AppealTicketService $tickets)
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:1', 'max:5000']]);
        $ticket = AppealTicket::where('uuid', $uuid)->firstOrFail();
        $tickets->reply($ticket, $request->user(), 'staff', $data['message']);

        return back()->with('admin_notice', __('admin/ops_ui.appeals.reply_added'));
    }

    public function close(Request $request, string $uuid, AppealTicketService $tickets, AccountOperations $accounts)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'rejected'])],
            'resolution' => ['required', 'string', 'min:3', 'max:2000'],
        ]);
        $ticket = AppealTicket::where('uuid', $uuid)->firstOrFail();
        $tickets->close($ticket, $data['status'], $data['resolution'], $accounts);

        return redirect()->route('admin.appeals.show', $uuid)->with('admin_notice', __('admin/ops_ui.appeals.ticket_closed'));
    }
}
