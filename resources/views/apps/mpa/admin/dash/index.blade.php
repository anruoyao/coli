@extends('adminLayout::index')

@section('headerButtons')
    @include('admin::operations.reset-cache')
@endsection

@section('pageContent')
    <x-admin.title :titleText="__('admin/dashboard.title')" :plain="true" />

    <section class="admin-monitor-hero" data-admin-glass="hero" aria-labelledby="admin-today">
        <div class="admin-monitor-inner">
            <h2 id="admin-today">Today</h2>
            <dl class="admin-monitor-metrics">
                <div><dt>Daily active users</dt><dd>{{ number_format($metrics['today']['dau']) }}</dd></div>
                <div><dt>New registrations</dt><dd>{{ number_format($metrics['today']['new']) }}</dd></div>
                <div><dt>Online now</dt><dd>{{ number_format($metrics['online']['total']) }}</dd></div>
                @can('admin.finance.view')
                    <div><dt>Completed payment volume</dt><dd>{{ collect($metrics['today']['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') ?: '0' }}</dd></div>
                @else
                    <div><dt>Posts today</dt><dd>{{ number_format($metrics['today']['posts']) }}</dd></div>
                @endcan
            </dl>
        </div>
    </section>

    <div class="admin-monitor-grid">
        <section class="admin-panel" aria-labelledby="admin-trends">
            <div class="admin-section-heading">
                <h2 id="admin-trends">Daily trends</h2>
                <div class="admin-segments" data-admin-glass="range" aria-label="Trend period" role="group">
                    @foreach([7, 30] as $period)
                        <a href="{{ route('admin.dash.index', ['days' => $period]) }}" @if($days === $period) aria-current="page" @endif>{{ $period }} days</a>
                    @endforeach
                </div>
            </div>
            <p class="admin-caption">Earlier dates use activity recorded on accounts and sessions.</p>
            <div class="admin-trend-grid" aria-hidden="true">
                @foreach(['dau' => 'Daily active users', 'new' => 'New users', 'posts' => 'Posts', 'comments' => 'Comments'] as $key => $label)
                    @php($max = max(1, ...array_column($metrics['series'], $key)))
                    <div class="admin-trend-chart">
                        <div class="admin-trend-label"><h3>{{ $label }}</h3><strong>{{ number_format($metrics['today'][$key]) }}</strong></div>
                        <div class="admin-trend">
                            @foreach($metrics['series'] as $date => $row)
                                <span title="{{ $date }} · {{ $row[$key] }}" style="--bar-height: {{ max(2, $row[$key] / $max * 100) }}%"></span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div data-admin-glass="accordion">
                <details>
                    <summary class="text-brand-900">Daily totals by date</summary>
                    <x-admin.table label="Daily trends by date">
                        <thead><tr><th scope="col">Date</th><th scope="col">DAU</th><th scope="col">New users</th><th scope="col">Posts</th><th scope="col">Comments</th>@can('admin.finance.view')<th scope="col">Completed volume</th>@endcan</tr></thead>
                        <tbody>
                            @foreach(array_reverse($metrics['series'], true) as $date => $row)
                                <tr><th scope="row">{{ $date }}</th><td>{{ $row['dau'] }}</td><td>{{ $row['new'] }}</td><td>{{ $row['posts'] }}</td><td>{{ $row['comments'] }}</td>
                                    @can('admin.finance.view')<td>{{ collect($row['payments'])->map(fn ($amount, $currency) => $currency.' '.number_format($amount, 2))->implode(' · ') ?: '0' }}</td>@endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </x-admin.table>
                </details>
            </div>
        </section>

        <section class="admin-panel" aria-labelledby="admin-attention">
            <h2 id="admin-attention">Needs attention</h2>
            <ul class="admin-attention-list">
                @foreach([
                    ['Reports', $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'report']],
                    ['Content reviews', array_sum($metrics['moderation']) - $metrics['moderation']['report'], 'admin.moderation.view', 'admin.moderation.index', ['type' => 'content']],
                    ['Withdrawals', $metrics['withdrawals'], 'admin.finance.view', 'admin.cashouts.index', ['status' => 'pending']],
                    ['Failed jobs', $metrics['failed'], 'admin.system.view', 'admin.system.index', []],
                ] as [$label, $value, $permission, $name, $params])
                    @can($permission)
                        <li><a href="{{ route($name, $params) }}{{ $name === 'admin.system.index' ? '#failed-jobs' : '' }}">
                            <span>{{ $label }}</span><strong>{{ $value === null ? 'Unavailable' : number_format($value) }}</strong><span aria-hidden="true">›</span>
                        </a></li>
                    @endcan
                @endforeach
            </ul>
            <p class="admin-caption mt-3">{{ number_format(array_sum($metrics['moderation'])) }} awaiting moderation · Queue backlog {{ $metrics['backlog'] === null ? 'unavailable' : number_format($metrics['backlog']) }}</p>
        </section>

        <section class="admin-panel admin-funnel" aria-labelledby="admin-funnel">
            <h2 id="admin-funnel">Registration funnel</h2>
            <p class="admin-caption">Accounts created in the last {{ $days }} calendar days. Interaction is a reaction or comment from another account on a cohort member’s post.</p>
            <ol class="admin-funnel-list">
                @foreach($metrics['cohort'] as $stage => $count)
                    @php($share = $metrics['cohort']['Registered'] ? 100 * $count / $metrics['cohort']['Registered'] : null)
                    <li><span>{{ $stage }}</span><strong>{{ number_format($count) }}</strong><span>{{ $share === null ? '—' : number_format($share, 1).'%' }}</span>
                        <div class="admin-funnel-track" aria-hidden="true"><span style="width: {{ min(100, $share ?? 0) }}%"></span></div>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
@endsection
