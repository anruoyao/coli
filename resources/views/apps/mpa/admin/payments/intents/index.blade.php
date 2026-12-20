@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="支付意图" />
    @include('admin::payments.intents.navigation')
    @include('admin::payments.intents.feedback')

    <div class="admin-toolbar admin-glass">
        <form method="GET" action="{{ route('admin.payments.intents') }}" aria-label="筛选支付意图">
            @php($gatewayNames = array_unique([...array_keys($definitions), ...array_filter([$filters['gateway'] ?? null])]))
            <x-admin.filter-field label="网关" name="gateway" :value="$filters['gateway'] ?? ''" :options="['' => '全部'] + collect($gatewayNames)->mapWithKeys(fn ($name) => [$name => $name])->all()" />
            <x-admin.filter-field label="状态" name="status" :value="$filters['status'] ?? ''" :options="['' => '全部'] + collect(\App\Enums\Payment\IntentStatus::cases())->mapWithKeys(fn ($status) => [$status->value => __('admin/trade_ui.status.'.$status->value)])->all()" />
            <x-admin.filter-field label="开始日期" type="date" name="from" :value="$filters['from'] ?? ''" />
            <x-admin.filter-field label="结束日期" type="date" name="to" :value="$filters['to'] ?? ''" />
            <x-admin.filter-field label="最小金额（最小货币单位）" type="number" min="0" name="min_amount" :value="$filters['min_amount'] ?? ''" />
            <x-admin.filter-field label="最大金额（最小货币单位）" type="number" min="0" name="max_amount" :value="$filters['max_amount'] ?? ''" />
            <x-admin.button type="submit" variant="primary">筛选</x-admin.button>
            <a class="admin-ops-button" href="{{ route('admin.payments.intents') }}">清除</a>
        </form>
    </div>

    <x-admin.table>
        <x-table.thead>
            <x-table.th>意图</x-table.th><x-table.th>用户</x-table.th><x-table.th>网关</x-table.th>
            <x-table.th>金额</x-table.th><x-table.th>状态</x-table.th><x-table.th>创建时间</x-table.th>
        </x-table.thead>
        <x-table.tbody>
            @forelse ($intents as $intent)
                <x-table.tr>
                    <x-table.td><a href="{{ route('admin.payments.intents.show', $intent->uuid) }}">{{ $intent->uuid }}</a></x-table.td>
                    <x-table.td>{{ $intent->user?->name ?? '—' }}</x-table.td>
                    <x-table.td>{{ $intent->gateway }}</x-table.td>
                    <x-table.td>{{ \App\Services\Payment\MinorAmount::decimal($intent->amount) }} {{ $intent->currency }}</x-table.td>
                    <x-table.td>{{ __('admin/trade_ui.status.'.$intent->status->value) }}</x-table.td>
                    <x-table.td>{{ $intent->created_at }}</x-table.td>
                </x-table.tr>
            @empty
                <x-table.empty colspan="6" />
            @endforelse
        </x-table.tbody>
    </x-admin.table>
    {{ $intents->links('components.admin.pagination') }}
@endsection
