@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :title-text="__('admin/system.title')" />
    <p class="text-lab-sc mb-4">{{ __('admin/system.subtitle') }}</p>
    <nav class="admin-toolbar" aria-label="{{ __('admin/system.title') }}">
        <a class="admin-ops-button" href="#queues">{{ __('admin/system.queues') }}</a>
        <a class="admin-ops-button" href="#failed-jobs">{{ __('admin/system.failed_jobs') }}</a>
        @if($includeFinance)
            <a class="admin-ops-button" href="#webhook-deliveries">{{ __('admin/system.webhooks') }}</a>
        @endif
    </nav>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
        <section class="admin-panel" aria-labelledby="system-dependencies">
            <h2 class="font-bold mb-3" id="system-dependencies">{{ __('admin/system.dependencies') }}</h2>
            <dl class="grid grid-cols-2 gap-3">
                @foreach(['cache' => $cache, 'redis' => $redis, 'database' => $database] as $dependency => $available)
                    <dt>{{ __('admin/system.'.$dependency) }}</dt>
                    <dd><span class="admin-badge" data-tone="{{ $available ? 'success' : 'danger' }}">{{ __('admin/system.'.($available ? 'reachable' : 'unavailable')) }}</span></dd>
                @endforeach
            </dl>
        </section>
        <section class="admin-panel" aria-labelledby="system-space">
            <h2 class="font-bold mb-3" id="system-space">{{ __('admin/system.space') }}</h2>
            <dl class="grid grid-cols-2 gap-3">
                @foreach($space as $label => $disk)
                    <dt>{{ __('admin/system.disk_'.$label) }}</dt>
                    <dd>
                        @if($disk['total'] > 0 && $disk['free'] !== false)
                            {{ __('admin/system.disk_capacity', ['free' => number_format($disk['free'] / 1073741824, 2), 'total' => number_format($disk['total'] / 1073741824, 2)]) }}
                        @else
                            {{ __('admin/system.unavailable') }}
                        @endif
                    </dd>
                @endforeach
            </dl>
        </section>
        <section class="admin-panel" aria-labelledby="system-indexing">
            <h2 class="font-bold mb-3" id="system-indexing">{{ __('admin/system.indexing') }}</h2>
            @if($seo)
                <dl class="grid grid-cols-2 gap-3">
                    <dt>{{ __('admin/system.sitemap') }}</dt><dd>{{ __('admin/system.'.($seo['enabled'] ? 'enabled' : 'disabled')) }}</dd>
                    <dt>{{ __('admin/system.sitemap_generated') }}</dt><dd>{{ $seo['generated'] ?? '—' }}</dd>
                    <dt>{{ __('admin/system.sitemap_count') }}</dt><dd>{{ number_format($seo['urls']) }}</dd>
                    <dt>{{ __('admin/system.index_cache') }}</dt><dd>{{ __('admin/system.'.match ($seo['cached']) { null => 'unavailable', true => 'cached', false => 'not_cached' }) }}</dd>
                    <dt>{{ __('admin/system.index_submitted') }}</dt><dd>{{ $seo['lastSubmission'] ?? '—' }}</dd>
                    <dt>{{ __('admin/system.indexnow') }}</dt><dd>{{ __('admin/system.'.($seo['indexnow'] ? 'configured' : 'unconfigured')) }}</dd>
                </dl>
            @else
                <p class="text-lab-sc">{{ __('admin/system.index_unavailable') }}</p>
            @endif
        </section>
        <section class="admin-panel" aria-labelledby="system-analytics">
            <h2 class="font-bold mb-3" id="system-analytics">{{ __('admin/system.analytics') }}</h2>
            @if($analytics === null)
                <p class="text-lab-sc">{{ __('admin/system.analytics_unavailable') }}</p>
            @elseif($analytics['aggregated_at'] === null)
                <p class="text-lab-sc">{{ __('admin/system.analytics_empty') }}</p>
            @else
                <dl class="grid grid-cols-2 gap-3">
                    <dt>{{ __('admin/system.analytics_date') }}</dt><dd>{{ $analytics['date'] }}</dd>
                    <dt>{{ __('admin/system.analytics_run') }}</dt><dd>{{ $analytics['aggregated_at'] }}</dd>
                    <dt>{{ __('admin/system.analytics_delay') }}</dt><dd>{{ __('admin/system.hours', ['value' => number_format($analytics['delay_seconds'] / 3600, 1)]) }}</dd>
                </dl>
            @endif
        </section>
    </div>

    <section class="admin-panel mb-5" id="queues" aria-labelledby="system-queues">
        <h2 class="font-bold mb-2" id="system-queues">{{ __('admin/system.queues') }}</h2>
        <p class="text-lab-sc mb-3">{{ __('admin/system.queue_connection') }}：<code>{{ $queueConnection ?: '—' }}</code></p>
        @if($queueState !== 'available')
            <p class="text-lab-sc mb-3">{{ __('admin/system.queue_'.$queueState) }}</p>
        @endif
        @if(in_array($queueState, ['available', 'partial'], true))
            <p class="text-lab-sc mb-3">{{ __('admin/system.queue_note') }}</p>
            <x-admin.table :label="__('admin/system.queues')">
                <thead><tr><th scope="col">{{ __('admin/system.filters.queue') }}</th><th scope="col">{{ __('admin/system.waiting') }}</th><th scope="col">{{ __('admin/system.reserved') }}</th></tr></thead>
                <tbody>
                    @foreach($queues as $queue)
                        <tr><th scope="row"><code>{{ $queue['name'] }}</code></th><td>{{ $queue['waiting'] === null ? '—' : number_format($queue['waiting']) }}</td><td>{{ $queue['reserved'] === null ? '—' : number_format($queue['reserved']) }}</td></tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        @endif
    </section>

    @include('admin::operations.system.failed-jobs')

    @if($includeFinance)
        <section class="admin-panel" id="webhook-deliveries" aria-labelledby="system-webhooks">
            <h2 class="font-bold mb-2" id="system-webhooks">{{ __('admin/system.webhooks') }}</h2>
            <p class="text-lab-sc mb-3">{{ __('admin/system.webhook_note') }}</p>
            @if($webhooks === null)
                <p class="text-lab-sc">{{ __('admin/system.webhook_unavailable') }}</p>
            @elseif($webhooks->isEmpty())
                <p class="text-lab-sc">{{ __('admin/system.'.($webhooks->onFirstPage() ? 'webhook_empty' : 'page_empty')) }}</p>
            @else
                <x-admin.table :label="__('admin/system.webhooks')">
                    <thead><tr><th scope="col">{{ __('admin/system.minute') }}</th><th scope="col">{{ __('admin/system.provider') }}</th><th scope="col">{{ __('admin/system.http_status') }}</th><th scope="col">{{ __('admin/system.deliveries') }}</th></tr></thead>
                    <tbody>
                        @foreach($webhooks as $delivery)
                            <tr><td>{{ $delivery->minute }}</td><td>{{ $delivery->provider }}</td><td>{{ $delivery->http_status }}</td><td>{{ number_format($delivery->deliveries) }}</td></tr>
                        @endforeach
                    </tbody>
                </x-admin.table>
            @endif
            @if($webhooks)
                @include('admin::operations.system.pagination', ['paginator' => $webhooks])
            @endif
        </section>
    @endif
@endsection
