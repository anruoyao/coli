@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="Admin audit log" />
    <x-content width="w-full">
        <form method="GET" action="{{ route('admin.audit.index') }}" class="flex flex-wrap items-end gap-3 mb-5">
            <label class="grid gap-1">Area<input name="area" value="{{ $filters['area'] ?? '' }}" maxlength="100" class="admin-ops-input"></label>
            <label class="grid gap-1">Action<input name="action" value="{{ $filters['action'] ?? '' }}" maxlength="50" class="admin-ops-input"></label>
            <label class="grid gap-1">Admin ID<input type="number" name="admin_id" min="1" value="{{ $filters['admin_id'] ?? '' }}" class="admin-ops-input w-32"></label>
            <label class="grid gap-1">Subject type<input name="subject_type" value="{{ $filters['subject_type'] ?? '' }}" maxlength="30" class="admin-ops-input w-32"></label>
            <label class="grid gap-1">Subject ID<input type="number" name="subject_id" min="1" value="{{ $filters['subject_id'] ?? '' }}" class="admin-ops-input w-32"></label>
            <label class="grid gap-1">From<input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="admin-ops-input"></label>
            <label class="grid gap-1">Through<input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="admin-ops-input"></label>
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.audit.index', 'exportRoute' => 'admin.audit.export'])
        </form>
        <div class="overflow-x-auto"><table class="admin-ops-table">
            <thead><tr><th>Time</th><th>Actor</th><th>Area / action</th><th>Subject</th><th>Details</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr><td>{{ $log->created_at?->toDateTimeString() }}</td>
                        <td>{{ $log->admin?->username ?? ($log->admin_id ? '#'.$log->admin_id : 'System or deleted account') }}<div class="text-lab-sc">{{ $log->ip_address }}</div></td>
                        <td>{{ $log->config_key }}<div class="text-lab-sc">{{ $log->action }}</div></td>
                        <td>{{ $log->subject_type ? $log->subject_type.' #'.$log->subject_id : '—' }}</td>
                        <td>@if($log->changes)<details><summary class="cursor-pointer text-brand-900">View details</summary><pre class="admin-ops-copy">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>@else — @endif</td></tr>
                @empty<tr><td colspan="5">No matching audit records.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-4">{{ $logs->links('pagination.index') }}</div>
    </x-content>
@endsection
