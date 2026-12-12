<h1>委托市场</h1>
<p>浏览创作需求，或发布委托寻找合适的创作者。</p>
@if ($data['requests']->isNotEmpty())
    <ul>
        @foreach ($data['requests'] as $commission)
            <li>
                <a href="{{ url('/commissions/'.$commission->uuid) }}">{{ $commission->title }}</a>
                @if ($commission->budget_min !== null || $commission->budget_max !== null)
                    <span>{{ $commission->currency }} {{ number_format(($commission->budget_min ?? 0) / 100, 2) }}–{{ $commission->budget_max === null ? '面议' : number_format($commission->budget_max / 100, 2) }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@else
    <p>暂时没有征集中的需求。</p>
@endif
