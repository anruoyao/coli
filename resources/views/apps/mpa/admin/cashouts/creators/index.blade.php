@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="作者提现审核"></x-admin.title>
    <div class="mb-4 flex gap-3 text-sm">
        <a href="{{ route('admin.cashouts.creators.index') }}">全部</a>
        <a href="{{ route('admin.cashouts.creators.index', ['status' => 'pending']) }}">待处理</a>
        <a href="{{ route('admin.cashouts.creators.index', ['status' => 'paid']) }}">已付款</a>
        <a href="{{ route('admin.cashouts.creators.index', ['status' => 'rejected']) }}">已拒绝</a>
    </div>
    <x-admin.table>
        <x-table.thead>
            <x-table.th>作者</x-table.th><x-table.th>金额</x-table.th><x-table.th>渠道</x-table.th>
            <x-table.th>状态</x-table.th><x-table.th>申请时间</x-table.th><x-table.th>操作</x-table.th>
        </x-table.thead>
        <tbody>
            @forelse($withdrawals as $item)
                <tr>
                    <td>{{ $item->user->name }} · {{ '@'.$item->user->username }}</td>
                    <td>¥{{ number_format((float) $item->amount, 2) }}</td>
                    <td>{{ $item->method }}</td><td>{{ $item->status }}</td>
                    <td>{{ $item->created_at->format('Y-m-d H:i') }}</td>
                    <td><a class="underline" href="{{ route('admin.cashouts.creators.show', $item->id) }}">查看审核</a></td>
                </tr>
            @empty
                <x-table.empty colspan="6"></x-table.empty>
            @endforelse
        </tbody>
    </x-admin.table>
    <div class="mt-4">{{ $withdrawals->links('components.admin.pagination') }}</div>
@endsection
