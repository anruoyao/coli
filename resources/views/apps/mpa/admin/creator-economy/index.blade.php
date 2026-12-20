@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title :titleText="__('admin/trade_ui.economy.title')"></x-admin.title>
    @if (session('creator_economy_status'))
        <div class="mb-4 rounded bg-green-100 p-3">{{ session('creator_economy_status') }}</div>
    @endif
    @if ($errors->has('gift_refund') || $errors->has('membership_refund'))
        <div class="mb-4 rounded bg-red-100 p-3">{{ $errors->first('gift_refund') ?: $errors->first('membership_refund') }}</div>
    @endif
    <nav class="mb-4 flex gap-4" aria-label="{{ __('admin/trade_ui.economy.title') }}">
        <a href="{{ route('admin.creator-economy.index', ['tab' => 'subscriptions']) }}" @if($tab === 'subscriptions') aria-current="page" @endif>{{ __('admin/trade_ui.economy.subscriptions') }}</a>
        <a href="{{ route('admin.creator-economy.index', ['tab' => 'gifts']) }}" @if($tab === 'gifts') aria-current="page" @endif>{{ __('admin/trade_ui.economy.gifts') }}</a>
        <a href="{{ route('admin.creator-economy.export', ['type' => $tab]) }}">{{ __('admin/ops_ui.actions.export_csv') }}</a>
    </nav>
    @if ($tab === 'subscriptions')
        <div class="overflow-x-auto">
            <table class="w-full text-left"><thead><tr><th>{{ __('admin/trade_ui.economy.subscriber') }}</th><th>{{ __('admin/trade_ui.economy.creator') }}</th><th>{{ __('admin/trade_ui.economy.plan') }}</th><th>{{ __('admin/trade_ui.economy.intent') }}</th><th>{{ __('admin/ops_ui.fields.status') }}</th><th>{{ __('admin/trade_ui.economy.period_end') }}</th><th>{{ __('admin/trade_ui.economy.review') }}</th><th>{{ __('admin/trade_ui.economy.actions') }}</th></tr></thead>
                <tbody>@forelse ($subscriptions as $membership)<tr class="border-t">
                    <td>{{ $membership->subscriber?->username }}</td><td>{{ $membership->creator?->username }}</td>
                    <td>{{ $membership->plan?->name }}</td><td>{{ $membership->paymentIntent?->uuid }}</td>
                    <td>{{ __('admin/trade_ui.status.'.$membership->status->value) }}</td><td>{{ $membership->current_period_end }}</td>
                    <td>{{ $membership->is_flagged ? $membership->flag_reason : '—' }}</td>
                    <td class="flex gap-2 py-2">
                        <form method="POST" action="{{ route('admin.creator-economy.memberships.flag', $membership) }}">@csrf @method('PATCH')
                            <input name="reason" maxlength="255" placeholder="{{ __('admin/trade_ui.economy.review_reason') }}" value="{{ $membership->is_flagged ? $membership->flag_reason : '' }}">
                            <button type="submit">{{ __($membership->is_flagged ? 'admin/trade_ui.economy.update_flag' : 'admin/trade_ui.economy.flag') }}</button>
                        </form>
                        @if ($membership->paymentIntent?->status?->value === 'succeeded')
                            <form method="POST" action="{{ route('admin.creator-economy.memberships.refund', $membership) }}">@csrf<button type="submit">{{ __('admin/trade_ui.economy.refund') }}</button></form>
                        @endif
                    </td>
                </tr>@empty<tr><td colspan="8" class="py-5">{{ __('admin/trade_ui.economy.empty_subscriptions') }}</td></tr>@endforelse</tbody>
            </table>
        </div>
        {{ $subscriptions->appends(['tab' => $tab])->links('components.admin.pagination') }}
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left"><thead><tr><th>UUID</th><th>{{ __('admin/trade_ui.economy.sender') }}</th><th>{{ __('admin/trade_ui.economy.creator') }}</th><th>{{ __('admin/trade_ui.economy.gift') }}</th><th>{{ __('admin/ops_ui.fields.amount') }}</th><th>{{ __('admin/ops_ui.fields.status') }}</th><th>{{ __('admin/trade_ui.economy.review') }}</th><th>{{ __('admin/trade_ui.economy.actions') }}</th></tr></thead>
                <tbody>@forelse ($gifts as $gift)<tr class="border-t">
                    <td>{{ $gift->uuid }}</td><td>{{ $gift->sender?->username }}</td><td>{{ $gift->recipient?->username }}</td>
                    <td>{{ $gift->gift?->name }}</td><td>{{ number_format($gift->amount_cents / 100, 2) }} {{ $gift->currency }}</td>
                    <td>{{ __('admin/trade_ui.status.'.$gift->status->value) }}</td><td>{{ $gift->is_flagged ? $gift->flag_reason : '—' }}</td>
                    <td class="flex gap-2 py-2">
                        <form method="POST" action="{{ route('admin.creator-economy.gifts.flag', $gift) }}">@csrf @method('PATCH')
                            <input name="reason" maxlength="255" placeholder="{{ __('admin/trade_ui.economy.review_reason') }}" value="{{ $gift->is_flagged ? $gift->flag_reason : '' }}">
                            <button type="submit">{{ __($gift->is_flagged ? 'admin/trade_ui.economy.update_flag' : 'admin/trade_ui.economy.flag') }}</button>
                        </form>
                        @if ($gift->status->value === 'succeeded')
                            <form method="POST" action="{{ route('admin.creator-economy.gifts.refund', $gift) }}">@csrf<button type="submit">{{ __('admin/trade_ui.economy.refund') }}</button></form>
                        @endif
                    </td>
                </tr>@empty<tr><td colspan="8" class="py-5">{{ __('admin/trade_ui.economy.empty_gifts') }}</td></tr>@endforelse</tbody>
            </table>
        </div>
        {{ $gifts->appends(['tab' => $tab])->links('components.admin.pagination') }}
    @endif
@endsection
