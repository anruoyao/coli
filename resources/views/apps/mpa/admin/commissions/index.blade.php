@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/trade_ui.commissions.title')"></x-admin.title>
    @if (session('status'))<div class="admin-panel mb-4 text-green-900" role="status">{{ session('status') }}</div>@endif
    <nav class="admin-toolbar admin-glass" aria-label="{{ __('admin/trade_ui.commissions.status_filter') }}">
        @foreach(['disputed', 'pending', 'resolved', 'all'] as $key)
            <a class="admin-ops-button" href="{{ route('admin.commissions.index', ['status' => $key]) }}" @if($status === $key) aria-current="page" @endif>{{ __('admin/trade_ui.commissions.tabs.'.$key) }}</a>
        @endforeach
    </nav>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="{{ __('admin/trade_ui.commissions.title') }}">
        <table class="admin-ops-table">
            <thead><tr><th>{{ __('admin/trade_ui.commissions.order') }}</th><th>{{ __('admin/trade_ui.commissions.request') }}</th><th>{{ __('admin/trade_ui.commissions.client') }}</th><th>{{ __('admin/trade_ui.commissions.creator') }}</th><th>{{ __('admin/trade_ui.commissions.escrow') }}</th><th>{{ __('admin/ops_ui.fields.status') }}</th><th>{{ __('admin/trade_ui.commissions.dispute') }}</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-t">
                        <td class="py-2"><a class="text-brand-900" href="{{ route('admin.commissions.show', $order->uuid) }}">{{ $order->uuid }}</a></td>
                        <td>{{ $order->request->title }}</td><td>{{ $order->client->username }}</td><td>{{ $order->creator->username }}</td>
                        <td>{{ number_format($order->amount_cents / 100, 2) }} {{ $order->paymentIntent->currency }}</td>
                        <td>{{ __('admin/trade_ui.status')[$order->status] ?? $order->status }}</td>
                        <td>@if($dispute = $order->disputes->first()){{ __('admin/trade_ui.status')[$dispute->status] ?? $dispute->status }}@else — @endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-5">{{ __('admin/trade_ui.commissions.empty') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links('components.admin.pagination') }}
@endsection
