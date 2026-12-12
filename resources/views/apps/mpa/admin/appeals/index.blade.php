@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="Appeal tickets" />
    <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <x-content><span class="text-lab-sc">Open</span><strong class="block text-title-3">{{ (int) $counts->open }}</strong></x-content>
        <x-content><span class="text-lab-sc">Reviewing</span><strong class="block text-title-3">{{ (int) $counts->reviewing }}</strong></x-content>
        <x-content><span class="text-lab-sc">Closed</span><strong class="block text-title-3">{{ (int) $counts->closed }}</strong></x-content>
    </div>
    <x-content width="w-full">
        <div class="overflow-x-auto"><table class="admin-ops-table">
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
        <div class="mt-4">{{ $tickets->links('pagination.index') }}</div>
    </x-content>
@endsection
