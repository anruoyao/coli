@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="支付意图" />
    @include('admin::payments.intents.navigation')
    @include('admin::payments.intents.feedback')

    <form method="GET" action="{{ route('admin.payments.intents') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <label>网关
            <select name="gateway">
                <option value="">全部</option>
                @foreach (array_unique([...array_keys($definitions), ...array_filter([$filters['gateway'] ?? null])]) as $name)
                    <option value="{{ $name }}" @selected(($filters['gateway'] ?? '') === $name)>{{ $name }}</option>
                @endforeach
            </select>
        </label>
        <label>状态
            <select name="status">
                <option value="">全部</option>
                @foreach (\App\Enums\Payment\IntentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->value }}</option>
                @endforeach
            </select>
        </label>
        <label>开始日期 <input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></label>
        <label>结束日期 <input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></label>
        <label>最小金额（最小货币单位） <input type="number" min="0" name="min_amount" value="{{ $filters['min_amount'] ?? '' }}"></label>
        <label>最大金额（最小货币单位） <input type="number" min="0" name="max_amount" value="{{ $filters['max_amount'] ?? '' }}"></label>
        <button type="submit" class="btn btn-primary">筛选</button>
        <a href="{{ route('admin.payments.intents') }}">清除</a>
    </form>

    <x-table.table>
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
                    <x-table.td>{{ $intent->status->value }}</x-table.td>
                    <x-table.td>{{ $intent->created_at }}</x-table.td>
                </x-table.tr>
            @empty
                <x-table.empty colspan="6" />
            @endforelse
        </x-table.tbody>
    </x-table.table>
    {{ $intents->links('pagination.index') }}
@endsection
