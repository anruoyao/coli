@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/trade_ui.commissions.order_title')"></x-admin.title>
    <div class="mb-4"><a class="admin-ops-button" href="{{ route('admin.commissions.index') }}">{{ __('admin/trade_ui.commissions.back') }}</a></div>
    <section class="admin-panel mb-6">
        <dl class="grid grid-cols-2 gap-3">
            <dt>{{ __('admin/trade_ui.commissions.order') }}</dt><dd>{{ $order->uuid }}</dd>
            <dt>{{ __('admin/ops_ui.fields.status') }}</dt><dd>{{ __('admin/trade_ui.status')[$order->status] ?? $order->status }}</dd>
            <dt>{{ __('admin/trade_ui.commissions.request') }}</dt><dd>{{ $order->request->title }}</dd>
            <dt>{{ __('admin/trade_ui.commissions.client') }}</dt><dd>{{ $order->client->username }}</dd>
            <dt>{{ __('admin/trade_ui.commissions.creator') }}</dt><dd>{{ $order->creator->username }}</dd>
            <dt>{{ __('admin/trade_ui.commissions.escrow') }}</dt><dd>{{ number_format($order->amount_cents / 100, 2) }} {{ $order->paymentIntent->currency }}</dd>
            <dt>{{ __('admin/trade_ui.commissions.platform_fee') }}</dt><dd>{{ number_format($order->platform_fee_cents / 100, 2) }} {{ $order->paymentIntent->currency }}</dd>
            <dt>{{ __('admin/trade_ui.commissions.payment_intent') }}</dt><dd>{{ $order->paymentIntent->uuid }} · {{ __('admin/trade_ui.status.'.$order->paymentIntent->status->value) }}</dd>
        </dl>
    </section>
    <h2 class="mb-3 text-lg font-semibold">{{ __('admin/trade_ui.commissions.dispute_history') }}</h2>
    @foreach ($order->disputes as $dispute)
        <article class="admin-panel mb-4">
            <p class="mb-2">{{ __('admin/trade_ui.status')[$dispute->status] ?? $dispute->status }} · {{ __('admin/trade_ui.commissions.opened_by', ['user' => $dispute->opener?->username ?? '—']) }} · {{ $dispute->created_at }}</p>
            <p class="mb-3 whitespace-pre-line">{{ $dispute->reason }}</p>
            @if ($dispute->resolution)<p class="mb-3 whitespace-pre-line">{{ $dispute->resolution }}</p>@endif
            @if ($dispute->status !== 'resolved')
                @can('admin.finance.manage')
                    <form method="POST" action="{{ route('admin.commissions.resolve', $dispute->id) }}" class="grid gap-3">
                        @csrf
                        <label>{{ __('admin/trade_ui.commissions.release_amount') }}
                            <input class="admin-ops-input block w-full" type="number" name="release_amount_cents" min="0" max="{{ $order->amount_cents }}" value="{{ old('release_amount_cents', $order->amount_cents) }}" required>
                        </label>
                        <label>{{ __('admin/trade_ui.commissions.resolution_note') }}
                            <textarea class="admin-ops-input block w-full" name="resolution" rows="4" minlength="10" maxlength="5000" required>{{ old('resolution') }}</textarea>
                        </label>
                        <div><x-admin.button type="submit" variant="primary">{{ __('admin/trade_ui.commissions.submit_resolution') }}</x-admin.button></div>
                    </form>
                @endcan
            @endif
        </article>
    @endforeach
@endsection
