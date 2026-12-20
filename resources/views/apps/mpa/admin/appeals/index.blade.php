@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.appeals.title')" />
    <dl class="admin-toolbar admin-glass admin-queue-summary" aria-label="{{ __('admin/ops_ui.appeals.counts') }}">
        <div><dt>{{ __('admin/ops_ui.appeals.statuses.open') }}</dt><dd>{{ (int) $counts->open }}</dd></div>
        <div><dt>{{ __('admin/ops_ui.appeals.statuses.reviewing') }}</dt><dd>{{ (int) $counts->reviewing }}</dd></div>
        <div><dt>{{ __('admin/ops_ui.appeals.statuses.closed') }}</dt><dd>{{ (int) $counts->closed }}</dd></div>
    </dl>
    <form method="GET" action="{{ route('admin.appeals.index') }}" class="admin-toolbar">
        <label class="admin-filter-field">{{ __('admin/ops_ui.fields.status') }}
            <select name="status" class="admin-ops-input">
                <option value="">{{ __('admin/ops_ui.appeals.all') }}</option>
                @foreach(['active', 'open', 'reviewing', 'closed'] as $option)
                    <option value="{{ $option }}" @selected($status === $option)>{{ __('admin/ops_ui.appeals.statuses.'.$option) }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="admin-ops-button">{{ __('admin/ops_ui.actions.filter') }}</button>
    </form>
    <x-content width="w-full">
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="{{ __('admin/ops_ui.appeals.title') }}"><table class="admin-ops-table">
            <thead><tr><th>{{ __('admin/ops_ui.appeals.ticket') }}</th><th>{{ __('admin/ops_ui.appeals.user') }}</th><th>{{ __('admin/ops_ui.fields.type') }}</th><th>{{ __('admin/ops_ui.fields.status') }}</th><th>{{ __('admin/ops_ui.appeals.assignee') }}</th><th>{{ __('admin/ops_ui.appeals.updated') }}</th></tr></thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td><a class="text-brand-900 underline" href="{{ route('admin.appeals.show', $ticket->uuid) }}">#{{ $ticket->id }} · {{ $ticket->subject }}</a></td>
                        <td>
                            @if($ticket->user?->username && me()->can('admin.users.view'))
                                <a class="underline" href="{{ route('admin.users.overview', $ticket->user_id) }}">{{ '@'.$ticket->user->username }}</a>
                            @else
                                {{ $ticket->user?->username ? '@'.$ticket->user->username : __('admin/ops_ui.appeals.removed_account') }}
                            @endif
                        </td>
                        <td>{{ __('admin/ops_ui.appeals.types')[$ticket->type] ?? $ticket->type }}</td><td>{{ __('admin/ops_ui.appeals.statuses')[$ticket->status] ?? $ticket->status }}</td>
                        <td>{{ $ticket->assignee?->username ? '@'.$ticket->assignee->username : __('admin/ops_ui.appeals.unassigned') }}</td>
                        <td>{{ $ticket->updated_at->format('Y-m-d H:i') }}</td>
                    </tr>
                @empty<tr><td colspan="6" class="text-lab-sc">{{ __('admin/ops_ui.appeals.empty') }}</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-4">{{ $tickets->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
