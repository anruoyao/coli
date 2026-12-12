<h1>Creative commissions</h1>
<p>Browse creative requests and hire independent creators with escrow-backed payments.</p>
@if ($data['requests']->isNotEmpty())
    <ul>
        @foreach ($data['requests'] as $commission)
            <li>
                <a href="{{ url('/commissions/'.$commission->uuid) }}">{{ $commission->title }}</a>
                @if ($commission->budget_min !== null || $commission->budget_max !== null)
                    <span>{{ $commission->currency }} {{ number_format(($commission->budget_min ?? 0) / 100, 2) }}–{{ $commission->budget_max === null ? 'open' : number_format($commission->budget_max / 100, 2) }}</span>
                @endif
            </li>
        @endforeach
    </ul>
@else
    <p>There are no open requests yet.</p>
@endif
