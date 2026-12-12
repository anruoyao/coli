@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="Commission orders"></x-page-title>
    @if (session('status'))<div class="mb-4 rounded bg-green-100 p-3">{{ session('status') }}</div>@endif
    <nav class="mb-4 flex gap-4">
        <a href="{{ route('admin.commissions.index', ['status' => 'disputed']) }}">Open disputes</a>
        <a href="{{ route('admin.commissions.index', ['status' => 'pending']) }}">Pending resolutions</a>
        <a href="{{ route('admin.commissions.index', ['status' => 'resolved']) }}">Resolved</a>
        <a href="{{ route('admin.commissions.index', ['status' => 'all']) }}">All orders</a>
    </nav>
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead><tr><th>Order</th><th>Request</th><th>Client</th><th>Creator</th><th>Escrow</th><th>Status</th><th>Dispute</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-t">
                        <td class="py-2"><a href="{{ route('admin.commissions.show', $order->uuid) }}">{{ $order->uuid }}</a></td>
                        <td>{{ $order->request->title }}</td><td>{{ $order->client->username }}</td><td>{{ $order->creator->username }}</td>
                        <td>{{ number_format($order->amount_cents / 100, 2) }} {{ $order->paymentIntent->currency }}</td>
                        <td>{{ $order->status }}</td>
                        <td>{{ $order->disputes->first()?->status ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-5">No commission orders.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links('pagination.index') }}
@endsection
