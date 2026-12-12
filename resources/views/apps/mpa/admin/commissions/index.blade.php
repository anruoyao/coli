@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Commission orders"></x-admin.title>
    @if (session('status'))<div class="admin-panel mb-4 text-green-900" role="status">{{ session('status') }}</div>@endif
    <nav class="admin-toolbar admin-glass" aria-label="Commission status">
        @foreach(['disputed' => 'Open disputes', 'pending' => 'Pending resolutions', 'resolved' => 'Resolved', 'all' => 'All orders'] as $key => $label)
            <a class="admin-ops-button" href="{{ route('admin.commissions.index', ['status' => $key]) }}" @if($status === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="admin-table-scroll" tabindex="0" role="region" aria-label="Commission orders">
        <table class="admin-ops-table">
            <thead><tr><th>Order</th><th>Request</th><th>Client</th><th>Creator</th><th>Escrow</th><th>Status</th><th>Dispute</th></tr></thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="border-t">
                        <td class="py-2"><a class="text-brand-900" href="{{ route('admin.commissions.show', $order->uuid) }}">{{ $order->uuid }}</a></td>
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
    {{ $orders->links('components.admin.pagination') }}
@endsection
