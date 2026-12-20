@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.appeals.ticket_title', ['id' => $ticket->id, 'subject' => $ticket->subject])" />
    <div class="grid gap-4 lg:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]">
        <x-content width="w-full">
            <div class="mb-4 flex flex-wrap justify-between gap-2 text-par-s text-lab-sc">
                <span>{{ '@'.$ticket->user->username }} · {{ __('admin/ops_ui.appeals.types')[$ticket->type] ?? $ticket->type }} · {{ __('admin/ops_ui.appeals.statuses')[$ticket->status] ?? $ticket->status }}</span>
                <span>{{ $ticket->created_at->format('Y-m-d H:i') }}</span>
            </div>
            <h2 class="mb-4 text-title-3 font-semibold">{{ $ticket->subject }}</h2>
            <div class="space-y-3">
                @foreach($ticket->messages as $message)
                    <article class="rounded-xl border border-bord-pr p-4">
                        @php($account = $message->sender ? '@'.$message->sender->username : __('admin/ops_ui.appeals.removed_account'))
                        <header class="mb-2 flex justify-between gap-3 text-cap-s text-lab-sc"><span>{{ __($message->sender_type === 'staff' ? 'admin/ops_ui.appeals.staff_sender' : 'admin/ops_ui.appeals.user_sender', ['account' => $account]) }}</span><time>{{ $message->created_at->format('Y-m-d H:i') }}</time></header>
                        <p class="whitespace-pre-wrap break-words text-par-s text-lab-pr2">{{ $message->message }}</p>
                    </article>
                @endforeach
            </div>
            @if(in_array($ticket->status, ['open', 'reviewing'], true))
                <form method="POST" action="{{ route('admin.appeals.reply', $ticket->uuid) }}" class="mt-5 grid gap-2">
                    @csrf
                    <label for="staff-reply" class="font-medium">{{ __('admin/ops_ui.appeals.reply_to_user') }}</label>
                    <textarea id="staff-reply" name="message" rows="4" maxlength="5000" required class="admin-ops-input"></textarea>
                    <div><button type="submit" class="admin-ops-button">{{ __('admin/ops_ui.appeals.send_reply') }}</button></div>
                </form>
            @endif
        </x-content>

        <aside class="space-y-4">
            @if(in_array($ticket->status, ['open', 'reviewing'], true))
            <x-content width="w-full">
                <h2 class="mb-3 font-semibold">{{ __('admin/ops_ui.appeals.assignment') }}</h2>
                <form method="POST" action="{{ route('admin.appeals.assign', $ticket->uuid) }}" class="grid gap-3">
                    @csrf
                    <select name="assignee_id" class="admin-ops-input" aria-label="{{ __('admin/ops_ui.appeals.assignee') }}">
                        <option value="">{{ __('admin/ops_ui.appeals.unassigned') }}</option>
                        @foreach($staff as $member)<option value="{{ $member->id }}" @selected($ticket->assignee_id === $member->id)>{{ '@'.$member->username }}</option>@endforeach
                    </select>
                    <button type="submit" class="admin-ops-button">{{ __('admin/ops_ui.appeals.save_assignment') }}</button>
                </form>
            </x-content>
            @endif
            @if(in_array($ticket->status, ['open', 'reviewing'], true))
                <x-content width="w-full">
                    <h2 class="mb-3 font-semibold">{{ __('admin/ops_ui.appeals.close') }}</h2>
                    <form method="POST" action="{{ route('admin.appeals.close', $ticket->uuid) }}" class="grid gap-3">
                        @csrf
                        <select name="status" class="admin-ops-input" aria-label="{{ __('admin/ops_ui.user_appeals.decision') }}"><option value="resolved">{{ __('admin/ops_ui.appeals.resolve') }}</option><option value="rejected">{{ __('admin/ops_ui.actions.reject') }}</option></select>
                        <textarea name="resolution" rows="4" maxlength="2000" required placeholder="{{ __('admin/ops_ui.appeals.resolution') }}" class="admin-ops-input"></textarea>
                        <button type="submit" class="admin-ops-button">{{ __('admin/ops_ui.appeals.close') }}</button>
                    </form>
                </x-content>
            @else
                <x-content width="w-full"><h2 class="font-semibold">{{ __('admin/ops_ui.appeals.statuses.closed') }} · {{ __('admin/ops_ui.appeals.statuses')[$ticket->status] ?? $ticket->status }}</h2><p class="mt-2 whitespace-pre-wrap text-par-s text-lab-sc">{{ $ticket->resolution }}</p><p class="mt-2 text-cap-s text-lab-sc">{{ $ticket->resolved_at?->format('Y-m-d H:i') }}</p></x-content>
            @endif
        </aside>
    </div>
@endsection
