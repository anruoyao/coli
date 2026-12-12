@php($commission = $data['commission'])

<h1>{{ $commission->title }}</h1>
<p class="meta-line">需求发布者 <a href="{{ $commission->user->profile_url }}">{{ $commission->user->name }}</a></p>
@if ($commission->category)<p><span class="pill">{{ $commission->category }}</span></p>@endif
@if ($commission->budget_min !== null || $commission->budget_max !== null)
    <p class="price">{{ $commission->currency }} {{ number_format(($commission->budget_min ?? 0) / 100, 2) }}–{{ $commission->budget_max === null ? '面议' : number_format($commission->budget_max / 100, 2) }}</p>
@endif
@if ($commission->deadline)<p>交付期限 {{ $commission->deadline->format('Y年n月j日') }}</p>@endif
<h2>需求说明</h2>
<div class="bio">{!! nl2br(e($commission->brief)) !!}</div>
