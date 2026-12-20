<h2 class="font-bold mb-2">{{ __('admin/ops_ui.devices.registered_devices') }}</h2>
<div class="overflow-x-auto"><table class="admin-ops-table">
    <thead><tr><th>{{ __('admin/ops_ui.devices.device') }}</th><th>{{ __('admin/ops_ui.devices.ip_address') }}</th><th>{{ __('admin/ops_ui.devices.last_online') }}</th><th>{{ __('admin/ops_ui.devices.session_status') }}</th></tr></thead>
    <tbody>
        @forelse($rows as $device)
            <tr><td>{{ $device->platform }} · {{ $device->browser }}</td><td>{{ $device->ip_address }}</td><td>{{ $device->last_online?->toDateTimeString() ?? '—' }}</td><td>{{ __($device->is_terminated ? 'admin/ops_ui.devices.terminated' : 'admin/ops_ui.devices.registered') }}</td></tr>
        @empty<tr><td colspan="4">{{ __('admin/ops_ui.devices.empty_devices') }}</td></tr>@endforelse
    </tbody>
</table></div>
<div class="mt-3 mb-6">{{ $rows->links('components.admin.pagination') }}</div>
<h2 class="font-bold mb-2">{{ __('admin/ops_ui.devices.web_app_sessions') }}</h2>
<div class="overflow-x-auto"><table class="admin-ops-table">
    <thead><tr><th>{{ __('admin/ops_ui.devices.client') }}</th><th>{{ __('admin/ops_ui.devices.ip_address') }}</th><th>{{ __('admin/ops_ui.devices.started') }}</th><th>{{ __('admin/ops_ui.fields.last_seen') }}</th></tr></thead>
    <tbody>
        @forelse($sessions as $login)
            <tr><td>{{ $login->platform }} · {{ $login->platform_detail }}</td><td>{{ $login->ip_address }}</td><td>{{ $login->started_at }}</td><td>{{ $login->last_seen_at }}</td></tr>
        @empty<tr><td colspan="4">{{ __('admin/ops_ui.devices.empty_sessions') }}</td></tr>@endforelse
    </tbody>
</table></div>
<div class="mt-3">{{ $sessions->links('components.admin.pagination') }}</div>
