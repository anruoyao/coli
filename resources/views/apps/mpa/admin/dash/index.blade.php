@extends('adminLayout::index')

@section('headerButtons')
    @include('admin::operations.reset-cache')
@endsection

@section('pageContent')
    <x-page-title :titleText="__('admin/dashboard.title')" />

    <x-content width="w-full">
        <h2 class="mb-2 font-semibold">Today</h2>
        <dl class="admin-overview-grid" aria-label="Today's activity">
            <div><dt>Daily active users</dt><dd>{{ number_format($metrics['today']['dau']) }}</dd><small>Unique accounts active today</small></div>
            <div><dt>New users</dt><dd>{{ number_format($metrics['today']['new']) }}</dd><small>Registered today</small></div>
            <div><dt>Posts</dt><dd>{{ number_format($metrics['today']['posts']) }}</dd><small>Active publications created today</small></div>
            <div><dt>Comments</dt><dd>{{ number_format($metrics['today']['comments']) }}</dd><small>Comments created today</small></div>
            @can('admin.finance.view')
                <div><dt>Transaction volume</dt><dd>{{ $metrics['today']['payments'] ? collect($metrics['today']['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') : '0' }}</dd><small>Completed payments initiated today</small></div>
            @endcan
            <div><dt>Online now</dt><dd>{{ number_format($metrics['online']['total']) }}</dd><small>Active web and app sessions</small></div>
        </dl>
    </x-content>

    <div class="mt-6">
        <x-content width="w-full">
            <h2 class="mb-3 font-semibold">Needs attention</h2>
            <ul class="admin-attention-list">
                @foreach([
                    ['Reports', $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'report']],
                    ['Content reviews', array_sum($metrics['moderation']) - $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'content']],
                    ['Withdrawals', $metrics['withdrawals'], 'admin.finance.view', 'admin.cashouts.index', ['status' => 'pending']],
                    ['Failed jobs', $metrics['failed'], 'admin.system.view', 'admin.system.index', []],
                ] as [$label, $value, $permission, $name, $params])
                    @can($permission)
                        <li>
                            <a href="{{ route($name, $params) }}{{ $name === 'admin.system.index' ? '#failed-jobs' : '' }}">
                                <span>{{ $label }}</span>
                                <strong>{{ $value === null ? 'Unavailable' : number_format($value) }}</strong>
                            </a>
                        </li>
                    @endcan
                @endforeach
            </ul>
            <p class="mt-4 text-lab-sc">{{ number_format(array_sum($metrics['moderation'])) }} awaiting moderation · Queue backlog {{ $metrics['backlog'] === null ? 'unavailable' : number_format($metrics['backlog']) }}</p>
        </x-content>
    </div>

    <div class="mt-6">
        <x-content width="w-full">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-semibold">Daily trends</h2>
                <x-tabs.tabs>
                    @foreach([7, 30] as $period)
                        <x-tabs.tab-item :active="$days === $period" :href="route('admin.dash.index', ['days' => $period])" :textLabel="$period.' days'" />
                    @endforeach
                </x-tabs.tabs>
            </div>
            <p class="mb-4 text-par-s text-lab-sc">Daily activity history builds as users return. Earlier dates use activity recorded on accounts and sessions.</p>
            <div class="mb-5 grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach(['dau' => 'Daily active users', 'new' => 'New users', 'posts' => 'Posts', 'comments' => 'Comments'] as $key => $label)
                    @php($max = max(1, max(array_column($metrics['series'], $key))))
                    <div class="rounded-xl border border-bord-sc p-4">
                        <h3 class="text-par-s font-medium">{{ $label }}</h3>
                        <div class="admin-trend" aria-label="{{ $label }} over {{ $days }} days">
                            @foreach($metrics['series'] as $date => $row)
                                <span title="{{ $date }} · {{ $row[$key] }}" style="--bar-height: {{ max(2, $row[$key] / $max * 100) }}%"></span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <details>
                <summary class="cursor-pointer text-brand-900">Daily totals by date</summary>
                <div class="mt-3 overflow-x-auto">
                    <table class="admin-ops-table">
                        <thead><tr><th>Date</th><th>DAU</th><th>New users</th><th>Posts</th><th>Comments</th>@can('admin.finance.view')<th>Completed volume</th>@endcan</tr></thead>
                        <tbody>
                            @foreach(array_reverse($metrics['series'], true) as $date => $row)
                                <tr><td>{{ $date }}</td><td>{{ $row['dau'] }}</td><td>{{ $row['new'] }}</td><td>{{ $row['posts'] }}</td><td>{{ $row['comments'] }}</td>
                                    @can('admin.finance.view')<td>{{ collect($row['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') ?: '0' }}</td>@endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </x-content>
    </div>

    <div class="mt-6">
        <x-content width="w-full">
            <h2 class="mb-2 font-semibold">Registration funnel</h2>
            <p class="mb-4 text-par-s text-lab-sc">Accounts created in the last {{ $days }} calendar days. Interaction means a reaction or comment from another account on a cohort member’s post.</p>
            <ol class="admin-funnel-list">
                @foreach($metrics['cohort'] as $stage => $count)
                    <li>
                        <span>{{ $stage }}</span>
                        <strong>{{ number_format($count) }}</strong>
                        <span>{{ $metrics['cohort']['Registered'] ? number_format(100 * $count / $metrics['cohort']['Registered'], 1).'%' : '—' }}</span>
                    </li>
                @endforeach
            </ol>
        </x-content>
    </div>
@endsection
