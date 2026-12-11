@extends('adminLayout::index')

@section('headerButtons')
    @include('admin::operations.reset-cache')
@endsection

@section('pageContent')
    <x-page-title :titleText="__('admin/dashboard.title')" />
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
        <x-metric.card :hasLink="false" title="Daily active users" desc="Unique accounts active today" :value="number_format($metrics['today']['dau'])" iconName="users-01" />
        <x-metric.card :hasLink="false" title="New users" desc="Registered today" :value="number_format($metrics['today']['new'])" iconName="users-01" />
        <x-metric.card :hasLink="false" title="Posts" desc="Active publications created today" :value="number_format($metrics['today']['posts'])" iconName="video-lib" />
        <x-metric.card :hasLink="false" title="Comments" desc="Comments created today" :value="number_format($metrics['today']['comments'])" iconName="chat-01" />
        @can('admin.finance.view')
            <x-metric.card :hasLink="false" title="Transaction volume" desc="Completed payments initiated today" :value="$metrics['today']['payments'] ? collect($metrics['today']['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') : '0'" iconName="banknote-01" />
        @endcan
        <x-metric.card :hasLink="false" title="Online now" desc="Active web and app sessions" :value="number_format($metrics['online']['total'])" iconName="wifi" />
    </div>

    <x-content width="w-full">
        <h2 class="font-bold mb-4">Needs attention</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-2">
            @foreach([
                ['Reports', $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'report']],
                ['Content reviews', array_sum($metrics['moderation']) - $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'content']],
                ['Withdrawals', $metrics['withdrawals'], 'admin.finance.view', 'admin.cashouts.index', ['status' => 'pending']],
                ['Failed jobs', $metrics['failed'], 'admin.system.view', 'admin.system.index', []],
            ] as [$label, $value, $permission, $name, $params])
                @can($permission)
                    <a href="{{ route($name, $params) }}{{ $name === 'admin.system.index' ? '#failed-jobs' : '' }}" class="rounded-xl border border-bord-sc p-4 hover:border-brand-900">
                        <span class="block text-lab-sc">{{ $label }}</span>
                        <strong class="text-xl">{{ $value === null ? 'Unavailable' : number_format($value) }}</strong>
                    </a>
                @endcan
            @endforeach
        </div>
        <p class="mt-4 text-lab-sc">{{ number_format(array_sum($metrics['moderation'])) }} awaiting moderation · Queue backlog {{ $metrics['backlog'] === null ? 'unavailable' : number_format($metrics['backlog']) }}</p>
    </x-content>

    <div class="mt-6">
        <x-content width="w-full">
            <div class="flex justify-between gap-3 flex-wrap mb-4">
                <h2 class="font-bold">Daily trends</h2>
                <x-tabs.tabs>
                    @foreach([7, 30] as $period)
                        <x-tabs.tab-item :active="$days === $period" :href="route('admin.dash.index', ['days' => $period])" :textLabel="$period.' days'" />
                    @endforeach
                </x-tabs.tabs>
            </div>
            <p class="text-par-s text-lab-sc mb-4">Daily activity history builds as users return. Earlier dates use activity recorded on accounts and sessions.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-5">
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
            <h2 class="font-bold mb-2">Registration funnel</h2>
            <p class="text-par-s text-lab-sc mb-4">Accounts created in the last {{ $days }} calendar days. Interaction means a reaction or comment from another account on a cohort member’s post.</p>
            <ol class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($metrics['cohort'] as $stage => $count)
                    <li class="border border-bord-sc rounded-xl p-4">
                        <span class="block text-lab-sc">{{ $stage }}</span>
                        <strong class="text-xl">{{ number_format($count) }}</strong>
                        <span class="text-par-s text-lab-sc">{{ $metrics['cohort']['Registered'] ? number_format(100 * $count / $metrics['cohort']['Registered'], 1).'%' : '—' }}</span>
                    </li>
                @endforeach
            </ol>
        </x-content>
    </div>
@endsection
