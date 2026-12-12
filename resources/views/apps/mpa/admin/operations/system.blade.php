@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="System health" />
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
        <x-content width="w-full">
            <h2 class="font-bold mb-3">Cache and Redis</h2>
            <dl class="grid grid-cols-2 gap-3">
                <dt>Cache ({{ config('cache.default') }})</dt><dd><span class="admin-badge" data-tone="{{ $cache ? 'success' : 'danger' }}" data-admin-glass="badge">{{ $cache ? 'Read/write OK' : 'Unavailable' }}</span></dd>
                <dt>Redis</dt><dd><span class="admin-badge" data-tone="{{ $redis ? 'success' : 'danger' }}" data-admin-glass="badge">{{ $redis ? 'Reachable' : 'Unavailable' }}</span></dd>
            </dl>
        </x-content>
        <x-content width="w-full">
            <h2 class="font-bold mb-3">Local storage</h2>
            <dl class="grid grid-cols-2 gap-3">
                @foreach($space as $label => $disk)
                    <dt>{{ $label }}</dt><dd>{{ $disk['total'] ? number_format($disk['free'] / 1073741824, 2).' GiB free / '.number_format($disk['total'] / 1073741824, 2).' GiB' : 'Unavailable' }}</dd>
                @endforeach
            </dl>
        </x-content>
        <x-content width="w-full">
            <h2 class="font-bold mb-3">Search indexing</h2>
            @if($seo)
                <dl class="grid grid-cols-2 gap-3">
                    <dt>Sitemap</dt><dd>{{ $seo['enabled'] ? 'Enabled' : 'Disabled' }}</dd>
                    <dt>Last generated</dt><dd>{{ $seo['generated'] ?? '—' }}</dd>
                    <dt>URLs at generation</dt><dd>{{ number_format($seo['urls']) }}</dd>
                    <dt>Index cache</dt><dd>{{ $seo['cached'] ? 'Present' : 'Empty' }}</dd>
                    <dt>Last accepted submission</dt><dd>{{ $seo['lastSubmission'] ?? '—' }}</dd>
                    <dt>IndexNow key</dt><dd>{{ $seo['indexnow'] ? 'Configured' : 'Awaiting generation' }}</dd>
                </dl>
            @else<p class="text-lab-sc">Indexing settings unavailable.</p>@endif
        </x-content>
        <x-content width="w-full">
            <h2 class="font-bold mb-3">Analytics aggregation</h2>
            @if($analytics)
                <dl class="grid grid-cols-2 gap-3">
                    <dt>Latest aggregated date</dt><dd>{{ $analytics['date'] ?? '—' }}</dd>
                    <dt>Last aggregation</dt><dd>{{ $analytics['aggregated_at'] ?? 'No runs recorded' }}</dd>
                    <dt>Delay</dt><dd>{{ $analytics['delay_seconds'] === null ? '—' : number_format($analytics['delay_seconds'] / 3600, 1).' hours' }}</dd>
                </dl>
            @else<p class="text-lab-sc">Analytics aggregation status unavailable.</p>@endif
        </x-content>
        <x-content width="w-full">
            <h2 class="font-bold mb-3">Queues · {{ config('queue.default') }}</h2>
            <table class="admin-ops-table">
                <thead><tr><th>Queue</th><th>Waiting / delayed</th><th>Reserved</th></tr></thead>
                <tbody>@foreach($queues as $queue)<tr><td>{{ $queue['name'] }}</td><td>{{ $queue['waiting'] ?? '—' }}</td><td>{{ $queue['reserved'] ?? '—' }}</td></tr>@endforeach</tbody>
            </table>
        </x-content>
    </div>
    <div class="mb-5" id="failed-jobs">
        <x-content width="w-full">
            <h2 class="font-bold mb-3">Failed jobs</h2>
            @if($failedJobs)
                <div class="overflow-x-auto"><table class="admin-ops-table">
                    <thead><tr><th>Job UUID</th><th>Connection</th><th>Queue</th><th>Failed at</th></tr></thead>
                    <tbody>
                        @forelse($failedJobs as $job)<tr><td>{{ $job->uuid }}</td><td>{{ $job->connection }}</td><td>{{ $job->queue }}</td><td>{{ $job->failed_at }}</td></tr>
                        @empty<tr><td colspan="4">No failed jobs.</td></tr>@endforelse
                    </tbody>
                </table></div>
                <div class="mt-3">{{ $failedJobs->fragment('failed-jobs')->links('components.admin.pagination') }}</div>
            @else<p class="text-lab-sc">Failed-job records unavailable for this connection.</p>@endif
        </x-content>
    </div>
    <x-content width="w-full">
        <h2 class="font-bold mb-3" id="webhook-deliveries">Payment webhook deliveries · last 7 days</h2>
        <div class="overflow-x-auto"><table class="admin-ops-table">
            <thead><tr><th>Minute</th><th>Provider</th><th>HTTP status</th><th>Deliveries</th></tr></thead>
            <tbody>
                @forelse($webhooks as $delivery)<tr><td>{{ $delivery->minute }}</td><td>{{ $delivery->provider }}</td><td>{{ $delivery->http_status }}</td><td>{{ $delivery->deliveries }}</td></tr>
                @empty<tr><td colspan="4">No webhook deliveries recorded.</td></tr>@endforelse
            </tbody>
        </table></div>
        <div class="mt-3">{{ $webhooks->fragment('webhook-deliveries')->links('components.admin.pagination') }}</div>
    </x-content>
@endsection
