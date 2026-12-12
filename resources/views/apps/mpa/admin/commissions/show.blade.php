@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Commission order"></x-admin.title>
    <div class="mb-4"><a class="admin-ops-button" href="{{ route('admin.commissions.index') }}">Back to commission orders</a></div>
    <section class="admin-panel mb-6">
        <dl class="grid grid-cols-2 gap-3">
            <dt>Order</dt><dd>{{ $order->uuid }}</dd>
            <dt>Status</dt><dd>{{ $order->status }}</dd>
            <dt>Request</dt><dd>{{ $order->request->title }}</dd>
            <dt>Client</dt><dd>{{ $order->client->username }}</dd>
            <dt>Creator</dt><dd>{{ $order->creator->username }}</dd>
            <dt>Escrow</dt><dd>{{ number_format($order->amount_cents / 100, 2) }} {{ $order->paymentIntent->currency }}</dd>
            <dt>Platform fee</dt><dd>{{ number_format($order->platform_fee_cents / 100, 2) }} {{ $order->paymentIntent->currency }}</dd>
            <dt>Payment intent</dt><dd>{{ $order->paymentIntent->uuid }} · {{ $order->paymentIntent->status->value }}</dd>
        </dl>
    </section>
    <h2 class="mb-3 text-lg font-semibold">Dispute history</h2>
    @foreach ($order->disputes as $dispute)
        <article class="admin-panel mb-4">
            <p class="mb-2">{{ $dispute->status }} · opened by {{ $dispute->opener?->username }} · {{ $dispute->created_at }}</p>
            <p class="mb-3 whitespace-pre-line">{{ $dispute->reason }}</p>
            @if ($dispute->resolution)<p class="mb-3 whitespace-pre-line">{{ $dispute->resolution }}</p>@endif
            @if ($dispute->status !== 'resolved')
                @can('admin.finance.manage')
                    <form method="POST" action="{{ route('admin.commissions.resolve', $dispute->id) }}" class="grid gap-3">
                        @csrf
                        <label>Gross amount released to creator in cents
                            <input class="admin-ops-input block w-full" type="number" name="release_amount_cents" min="0" max="{{ $order->amount_cents }}" value="{{ old('release_amount_cents', $order->amount_cents) }}" required>
                        </label>
                        <label>Resolution note
                            <textarea class="admin-ops-input block w-full" name="resolution" rows="4" minlength="10" maxlength="5000" required>{{ old('resolution') }}</textarea>
                        </label>
                        <div><x-admin.button type="submit" variant="primary">Submit resolution</x-admin.button></div>
                    </form>
                @endcan
            @endif
        </article>
    @endforeach
@endsection
