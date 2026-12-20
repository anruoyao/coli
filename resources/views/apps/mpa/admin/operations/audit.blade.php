@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/ops_ui.audit.title')" />
    <div class="admin-toolbar admin-glass">
        <form method="GET" action="{{ route('admin.audit.index') }}" aria-label="{{ __('admin/ops_ui.audit.filters') }}">
            <x-admin.filter-field :label="__('admin/ops_ui.audit.area')" name="area" maxlength="100" :value="$filters['area'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.fields.action')" name="action" maxlength="50" :value="$filters['action'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.audit.admin_id')" type="number" name="admin_id" min="1" class="w-28" :value="$filters['admin_id'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.audit.subject_type')" name="subject_type" maxlength="30" :value="$filters['subject_type'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.audit.subject_id')" type="number" name="subject_id" min="1" class="w-28" :value="$filters['subject_id'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.fields.from')" type="date" name="from" :value="$filters['from'] ?? ''" />
            <x-admin.filter-field :label="__('admin/ops_ui.fields.to')" type="date" name="to" :value="$filters['to'] ?? ''" />
            @include('admin::operations.filter-actions', ['listRoute' => 'admin.audit.index', 'exportRoute' => 'admin.audit.export'])
        </form>
    </div>
        <div class="admin-table-scroll" tabindex="0" role="region" aria-label="{{ __('admin/ops_ui.audit.records') }}"><table class="admin-ops-table">
        <thead><tr><th>{{ __('admin/ops_ui.audit.time') }}</th><th>{{ __('admin/ops_ui.audit.actor') }}</th><th>{{ __('admin/ops_ui.audit.area_action') }}</th><th>{{ __('admin/ops_ui.audit.subject') }}</th><th>{{ __('admin/ops_ui.fields.details') }}</th></tr></thead>
        <tbody>
            @forelse($logs as $log)
                <tr><td>{{ $log->created_at?->toDateTimeString() }}</td>
                    <td>{{ $log->admin?->username ?? ($log->admin_id ? '#'.$log->admin_id : __('admin/ops_ui.audit.missing_actor')) }}<div class="text-lab-sc">{{ $log->ip_address }}</div></td>
                    <td>{{ $log->config_key }}<div class="text-lab-sc">{{ $log->action }}</div></td>
                    <td>{{ $log->subject_type ? $log->subject_type.' #'.$log->subject_id : '—' }}</td>
                    <td>@if($log->changes)<details><summary class="cursor-pointer text-brand-900">{{ __('admin/ops_ui.audit.view_details') }}</summary><pre class="admin-ops-copy">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre></details>@else — @endif</td></tr>
            @empty<tr><td colspan="5">{{ __('admin/ops_ui.audit.empty') }}</td></tr>@endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $logs->links('components.admin.pagination') }}</div>
@endsection
