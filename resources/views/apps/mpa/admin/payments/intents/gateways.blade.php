@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="支付网关状态" />
    @include('admin::payments.intents.navigation')
    @include('admin::payments.intents.feedback')

    <p class="mb-3">当前默认网关 {{ $default }}</p>
    @can('admin.finance.manage')
        <form method="POST" action="{{ route('admin.payments.gateways.default') }}" class="mb-4 flex items-end gap-3">
            @csrf
            <label>默认网关
                <select name="gateway">
                    <option value="">使用环境配置</option>
                    @foreach ($definitions as $name => $capability)
                        <option value="{{ $name }}" @selected($override === $name) @disabled(! $capability->configured)>{{ $name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn btn-primary">保存</button>
        </form>
    @endcan

    <x-admin.table>
        <x-table.thead>
            <x-table.th>网关</x-table.th><x-table.th>配置</x-table.th><x-table.th>货币</x-table.th>
            <x-table.th>退款</x-table.th><x-table.th>Webhook</x-table.th><x-table.th>最近 Webhook</x-table.th>
        </x-table.thead>
        <x-table.tbody>
            @foreach ($definitions as $name => $capability)
                <x-table.tr>
                    <x-table.td>{{ $name }}</x-table.td>
                    <x-table.td>{{ $capability->configured ? '已配置' : '未配置' }}</x-table.td>
                    <x-table.td>{{ implode(', ', $capability->currencies) }}</x-table.td>
                    <x-table.td>{{ $capability->refunds ? '支持' : '—' }}</x-table.td>
                    <x-table.td>{{ $capability->webhooks ? '支持' : '—' }}</x-table.td>
                    <x-table.td>
                        @forelse ($recent[$name] as $event)
                            <div>{{ $event->created_at }} · {{ $event->type }} · {{ __('admin/trade_ui.webhook_status')[$event->status] ?? $event->status }}</div>
                        @empty
                            —
                        @endforelse
                    </x-table.td>
                </x-table.tr>
            @endforeach
        </x-table.tbody>
    </x-admin.table>
@endsection
