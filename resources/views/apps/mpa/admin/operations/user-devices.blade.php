<h2 class="font-bold mb-2">Registered devices</h2>
<div class="overflow-x-auto"><table class="admin-ops-table">
    <thead><tr><th>Device</th><th>IP address</th><th>Last online</th><th>Session status</th></tr></thead>
    <tbody>
        @forelse($rows as $device)
            <tr><td>{{ $device->platform }} · {{ $device->browser }}</td><td>{{ $device->ip_address }}</td><td>{{ $device->last_online?->toDateTimeString() ?? '—' }}</td><td>{{ $device->is_terminated ? 'Terminated' : 'Registered' }}</td></tr>
        @empty<tr><td colspan="4">No devices recorded.</td></tr>@endforelse
    </tbody>
</table></div>
<div class="mt-3 mb-6">{{ $rows->links('components.admin.pagination') }}</div>
<h2 class="font-bold mb-2">Web and app sessions</h2>
<div class="overflow-x-auto"><table class="admin-ops-table">
    <thead><tr><th>Client</th><th>IP address</th><th>Started</th><th>Last seen</th></tr></thead>
    <tbody>
        @forelse($sessions as $login)
            <tr><td>{{ $login->platform }} · {{ $login->platform_detail }}</td><td>{{ $login->ip_address }}</td><td>{{ $login->started_at }}</td><td>{{ $login->last_seen_at }}</td></tr>
        @empty<tr><td colspan="4">No sessions recorded.</td></tr>@endforelse
    </tbody>
</table></div>
<div class="mt-3">{{ $sessions->links('components.admin.pagination') }}</div>
