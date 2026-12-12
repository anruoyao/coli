@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Appeal tickets" />
    <dl class="admin-toolbar admin-glass admin-queue-summary" aria-label="Appeal ticket counts">
        <div><dt>Open</dt><dd>{{ (int) $counts->open }}</dd></div>
        <div><dt>Reviewing</dt><dd>{{ (int) $counts->reviewing }}</dd></div>
        <div><dt>Closed</dt><dd>{{ (int) $counts->closed }}</dd></div>
    </dl>
    <x-content width="w-full">
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Appeal tickets"><table class="admin-ops-table">
            <thead><tr><th>Ticket</th><th>User</th><th>Type</th><th>Status</th><th>Assignee</th><th>Updated</th></tr></thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td><a class="text-brand-900 underline" href="{{ route('admin.appeals.show', $ticket->uuid) }}">#{{ $ticket->id }} · {{ $ticket->subject }}</a></td>
                        <td><a class="underline" href="{{ route('admin.users.overview', $ticket->user_id) }}">{{ '@'.$ticket->user?->username }}</a></td>
                        <td>{{ ucfirst($ticket->type) }}</td><td>{{ ucfirst($ticket->status) }}</td>
                        <td>{{ $ticket->assignee?->username ? '@'.$ticket->assignee->username : 'Unassigned' }}</td>
                        <td>{{ $ticket->updated_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty<tr><td colspan="6" class="text-lab-sc">No appeal tickets.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-4">{{ $tickets->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
