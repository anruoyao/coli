@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Admin audit log" />
    <div class="admin-toolbar admin-glass">
        <form method="GET" action="{{ route('admin.audit.index') }}" aria-label="Audit filters">
            <x-admin.filter-field label="Area" name="area" maxlength="100" :value="$filters['area'] ?? ''" />
            <x-admin.filter-field label="Action" name="action" maxlength="50" :value="$filters['action'] ?? ''" />
            <x-admin.filter-field label="Admin ID" type="number" name="admin_id" min="1" class="w-28" :value="$filters['admin_id'] ?? ''" />
            <x-admin.filter-field label="Subject type" name="subject_type" maxlength="30" :value="$filters['subject_type'] ?? ''" />
            <x-admin.filter-field label="Subject ID" type="number" name="subject_id" min="1" class="w-28" :value="$filters['subject_id'] ?? ''" />
            <x-admin.filter-field label="From" type="date" name="from" :value="$filters['from'] ?? ''" />
            <x-admin.filter-field label="Through" type="date" name="to" :value="$filters['to'] ?? ''" />
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.audit.index', 'exportRoute' => 'admin.audit.export'])
        </form>
    </div>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Admin audit records"><table class="admin-ops-table">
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
    <div class="mt-4">{{ $logs->links('components.admin.pagination') }}</div>
@endsection
