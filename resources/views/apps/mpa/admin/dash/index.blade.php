@extends('adminLayout::index')

@section('headerButtons')
    @include('admin::operations.reset-cache')
@endsection

@section('pageContent')
    @php
        $label = fn ($key, $replace = []) => __('admin/overview.'.$key, $replace);
        $canFinance = me()->can('admin.finance.view');
        $canSystem = me()->can('admin.system.view');
        $unknown = $label('unavailable');
        $currencies = $metrics['today']['payments'];
        $amount = function ($total) {
            [$whole, $decimal] = array_pad(explode('.', (string) $total, 2), 2, '');
            $whole = preg_replace('/(?<=\d)(?=(?:\d{3})+$)/', ',', $whole);
            return $whole.'.'.str_pad(rtrim($decimal, '0'), 2, '0');
        };
        $indicators = [
            ['today_dau', 'users', number_format($metrics['today']['dau']), 'today_activity_note'],
            ['today_new', 'user-add', number_format($metrics['today']['new']), 'today_new_note'],
            ['online', 'pulse', number_format($metrics['online']['total']), 'online_note'],
            $canFinance ? ['today_payments', 'wallet', null, 'today_payments_note'] : ['today_posts', 'post', number_format($metrics['today']['posts']), 'today_posts_note'],
        ];
        $seriesLabels = ['dau' => $label('dau'), 'new' => $label('new'), 'posts' => $label('posts'), 'comments' => $label('comments')];
        $firstDay = array_key_first($metrics['series']);
        $lastDay = array_key_last($metrics['series']);
        $quickLinks = [
            ['admin.moderation.view', 'moderation', 'admin.moderation.index'],
            ['admin.users.view', 'users', 'admin.users.index'],
            ['admin.audit.view', 'audit', 'admin.audit.index'],
            ['admin.system.view', 'system', 'admin.system.index'],
            ['admin.finance.view', 'payments', 'admin.payments.index'],
            ['admin.collections.manage', 'collections', 'admin.collections.index'],
        ];
        $quickLinks = array_filter($quickLinks, fn ($item) => me()->can($item[0]));
    @endphp

    <div class="admin-overview-heading">
        <x-admin.title :titleText="__('admin/workspace.nav.overview')" :caption="$label('lead')" :plain="true" />
        <time class="admin-overview-date" datetime="{{ $metrics['date'] }}"><x-admin.symbol name="calendar" />{{ $label('today_date', ['date' => $metrics['date'], 'zone' => config('app.timezone')]) }}</time>
    </div>

    <dl class="admin-kpi-grid" aria-label="{{ $label('today') }}">
        @foreach($indicators as [$key, $icon, $value, $note])
            <div class="admin-kpi">
                <dt><span>{{ $label($key) }}</span><span class="admin-kpi-icon"><x-admin.symbol :name="$icon" /></span></dt>
                <dd>
                    @if($value !== null || ! $currencies)
                        <strong class="admin-kpi-value">{{ $value ?? '0' }}</strong>
                    @else
                        <strong class="admin-kpi-currencies">
                            @foreach($currencies as $currency => $total)
                                <span>{{ $amount($total) }} <small>{{ $currency }}</small></span>
                            @endforeach
                        </strong>
                    @endif
                    <span class="admin-kpi-note">{{ $label($note) }}</span>
                </dd>
            </div>
        @endforeach
    </dl>

    <div class="admin-monitor-grid">
        <div class="admin-monitor-stack">
            <section class="admin-panel" aria-labelledby="admin-trends">
                <div class="admin-section-heading">
                    <h2 id="admin-trends">{{ $label('trends') }}</h2>
                    <nav class="admin-segments" aria-label="{{ $label('period') }}">
                        @foreach([7, 30] as $period)
                            <a href="{{ route('admin.dash.index', ['days' => $period]) }}" @if($days === $period) aria-current="page" @endif>{{ $label('days', ['count' => $period]) }}</a>
                        @endforeach
                    </nav>
                </div>
                <p class="admin-caption">{{ $label('trends_note') }}</p>
                <div class="admin-trend-grid" aria-hidden="true">
                    @foreach($seriesLabels as $key => $text)
                        @php
                            $max = max(1, ...array_column($metrics['series'], $key));
                        @endphp
                        <div class="admin-trend-chart">
                            <div class="admin-trend-label"><h3>{{ $text }}</h3><strong>{{ number_format($metrics['today'][$key]) }}</strong></div>
                            <div class="admin-trend">
                                @foreach($metrics['series'] as $date => $row)
                                    <span title="{{ $date }} · {{ number_format($row[$key]) }}" style="--bar-height: {{ $row[$key] / $max * 100 }}%"></span>
                                @endforeach
                            </div>
                            <div class="admin-trend-axis"><span>{{ substr($firstDay, 5) }}</span><span>{{ substr($lastDay, 5) }}</span></div>
                        </div>
                    @endforeach
                </div>
                <details class="admin-trend-details">
                    <summary>{{ $label('daily_table') }}</summary>
                    <x-admin.table :label="$label('daily_table')">
                        <thead><tr><th scope="col">{{ $label('date') }}</th>@foreach($seriesLabels as $text)<th scope="col">{{ $text }}</th>@endforeach @if($canFinance)<th scope="col">{{ $label('payment_total') }}</th>@endif</tr></thead>
                        <tbody>
                            @foreach(array_reverse($metrics['series'], true) as $date => $row)
                                <tr>
                                    <th scope="row">{{ $date }}</th>
                                    @foreach(array_keys($seriesLabels) as $key)<td>{{ number_format($row[$key]) }}</td>@endforeach
                                    @if($canFinance)<td>{{ collect($row['payments'])->map(fn ($total, $currency) => $currency.' '.$amount($total))->implode(' · ') ?: '0' }}</td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </x-admin.table>
                </details>
            </section>

            <section class="admin-panel" aria-labelledby="admin-funnel">
                <h2 class="font-bold" id="admin-funnel">{{ $label('funnel') }}</h2>
                <p class="admin-caption mt-1">{{ $label('funnel_note', ['count' => $days]) }}</p>
                <ol class="admin-funnel-list">
                    @foreach(['Registered' => 'registered', 'Published' => 'published', 'Received interaction' => 'engaged'] as $stage => $key)
                        @php
                            $count = $metrics['cohort'][$stage];
                            $share = $metrics['cohort']['Registered'] ? 100 * $count / $metrics['cohort']['Registered'] : null;
                        @endphp
                        <li>
                            <span>{{ $label('funnel_stages.'.$key) }}</span><strong>{{ number_format($count) }}</strong><span>{{ $share === null ? '—' : number_format($share, 1).'%' }}</span>
                            <div class="admin-funnel-track" aria-hidden="true"><span style="width: {{ min(100, $share ?? 0) }}%"></span></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <div class="admin-monitor-stack">
            @if($metrics['attention'])
                <section class="admin-panel" aria-labelledby="admin-attention">
                    <h2 class="font-bold" id="admin-attention">{{ $label('attention') }}</h2>
                    <p class="admin-caption mt-1">{{ $label('attention_note') }}</p>
                    <ul class="admin-attention-list">
                        @foreach($metrics['attention'] as $key => [$value, $icon, $href, $tone])
                            <li>
                                <a href="{{ $href }}">
                                    <span class="admin-attention-icon"><x-admin.symbol :name="$icon" /></span>
                                    <span>{{ $label('tasks.'.$key) }}</span>
                                    <span class="admin-badge" data-tone="{{ $tone }}">{{ $value === null ? $unknown : number_format($value) }}</span>
                                    <x-admin.symbol name="chevron-right" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    @if($canSystem)
                        <p class="admin-caption mt-3">{{ $label('backlog', ['count' => $metrics['backlog'] === null ? $unknown : number_format($metrics['backlog'])]) }}</p>
                    @endif
                </section>
            @endif

            @if($quickLinks)
                <section class="admin-panel" aria-labelledby="admin-quick-links">
                    <h2 class="font-bold" id="admin-quick-links">{{ $label('quick_links') }}</h2>
                    <div class="admin-quick-links">
                        @foreach($quickLinks as [, $key, $name])
                            <a href="{{ route($name, in_array($key, ['moderation', 'audit'], true) ? ['filters' => 'apply'] : []) }}">{{ __('admin/workspace.nav.'.$key) }}<x-admin.symbol name="arrow-right" /></a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
