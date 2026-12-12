@extends('adminLayout::index')

@section('pageContent')
    <x-page-title :titleText="'支付意图 '.$intent->uuid" />
    @include('admin::payments.intents.navigation')
    @include('admin::payments.intents.feedback')

    <dl class="mb-4 grid grid-cols-2 gap-2">
        <dt>用户</dt><dd>{{ $intent->user?->name ?? '—' }}</dd>
        <dt>网关</dt><dd>{{ $intent->gateway }}</dd>
        <dt>网关参考号</dt><dd>{{ $intent->reference ?? '—' }}</dd>
        <dt>金额</dt><dd>{{ \App\Services\Payment\MinorAmount::decimal($intent->amount) }} {{ $intent->currency }}</dd>
        <dt>状态</dt><dd>{{ $intent->status->value }}</dd>
        <dt>说明</dt><dd>{{ $intent->description ?: '—' }}</dd>
        <dt>创建时间</dt><dd>{{ $intent->created_at }}</dd>
        <dt>支付时间</dt><dd>{{ $intent->paid_at ?? '—' }}</dd>
        <dt>到期时间</dt><dd>{{ $intent->expires_at }}</dd>
    </dl>

    <h2 class="mb-2 font-semibold">退款</h2>
    @can('admin.finance.manage')
        @if ($canRefund)
            <form method="POST" action="{{ route('admin.payments.refunds.confirm', $intent->uuid) }}" class="mb-4 flex flex-wrap items-end gap-3">
                @csrf
                <label>退款金额（最小货币单位） <input type="number" min="1" max="{{ $intent->amount }}" name="amount" required></label>
                <label>退款原因 <input type="text" maxlength="120" name="reason" required></label>
                <button type="submit" class="btn btn-primary">审核退款</button>
            </form>
        @endif
    @endcan
    <x-table.table>
        <x-table.thead>
            <x-table.th>网关退款号</x-table.th><x-table.th>金额</x-table.th><x-table.th>状态</x-table.th>
            <x-table.th>原因</x-table.th><x-table.th>创建时间</x-table.th>
        </x-table.thead>
        <x-table.tbody>
            @forelse ($refunds as $refund)
                <x-table.tr>
                    <x-table.td>{{ $refund->gateway_refund_id ?? '—' }}</x-table.td>
                    <x-table.td>{{ \App\Services\Payment\MinorAmount::decimal($refund->amount) }} {{ $refund->currency }}</x-table.td>
                    <x-table.td>{{ $refund->status->value }} @if ($refund->metadata['needs_review'] ?? false)（需核对）@endif</x-table.td>
                    <x-table.td>{{ $refund->reason }}</x-table.td>
                    <x-table.td>{{ $refund->created_at }}</x-table.td>
                </x-table.tr>
            @empty
                <x-table.empty colspan="5" />
            @endforelse
        </x-table.tbody>
    </x-table.table>
    {{ $refunds->withQueryString()->links('pagination.index') }}

    <h2 class="mt-4 mb-2 font-semibold">Webhook 事件</h2>
    <x-table.table>
        <x-table.thead>
            <x-table.th>事件 ID</x-table.th><x-table.th>类型</x-table.th><x-table.th>状态</x-table.th>
            <x-table.th>处理时间</x-table.th><x-table.th>错误</x-table.th>
        </x-table.thead>
        <x-table.tbody>
            @forelse ($events as $event)
                <x-table.tr>
                    <x-table.td>{{ $event->event_id }}</x-table.td>
                    <x-table.td>{{ $event->type }}</x-table.td>
                    <x-table.td>{{ $event->status }}</x-table.td>
                    <x-table.td>{{ $event->processed_at ?? '—' }}</x-table.td>
                    <x-table.td>{{ $event->error ?? '—' }}</x-table.td>
                </x-table.tr>
            @empty
                <x-table.empty colspan="5" />
            @endforelse
        </x-table.tbody>
    </x-table.table>
    {{ $events->withQueryString()->links('pagination.index') }}
@endsection
