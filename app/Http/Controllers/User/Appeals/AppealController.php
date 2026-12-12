<?php

namespace App\Http\Controllers\User\Appeals;

use App\Http\Controllers\Controller;
use App\Models\AppealTicket;
use App\Services\Appeals\AppealTicketService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppealController extends Controller
{
    public function index(Request $request)
    {
        $tickets = AppealTicket::with('messages.sender')
            ->where('user_id', $request->user()->id)
            ->latest('updated_at')->paginate(10);

        return view('user.appeals.index', compact('tickets'));
    }

    public function store(Request $request, AppealTicketService $tickets)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['ban', 'content', 'other'])],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);
        $ticket = $tickets->create($request->user(), $data);

        return redirect()->route('user.appeals.index')->with('status', 'Appeal ticket #'.$ticket->id.' submitted.');
    }

    public function reply(Request $request, string $uuid, AppealTicketService $tickets)
    {
        $data = $request->validate(['message' => ['required', 'string', 'min:1', 'max:5000']]);
        $ticket = AppealTicket::where('uuid', $uuid)->where('user_id', $request->user()->id)->firstOrFail();
        $tickets->reply($ticket, $request->user(), 'user', $data['message']);

        return redirect()->route('user.appeals.index')->with('status', 'Reply added.');
    }
}
