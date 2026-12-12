<nav class="admin-toolbar admin-glass" aria-label="支付管理">
    @foreach(['admin.payments.intents' => '支付意图', 'admin.payments.gateways' => '网关状态', 'admin.payments.index' => '历史支付'] as $route => $label)
        <a class="admin-ops-button" href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
