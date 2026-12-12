@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="Creator economy"></x-admin.title>
    @if (session('creator_economy_status'))
        <div class="mb-4 rounded bg-green-100 p-3">{{ session('creator_economy_status') }}</div>
    @endif
    @if ($errors->has('gift_refund') || $errors->has('membership_refund'))
        <div class="mb-4 rounded bg-red-100 p-3">{{ $errors->first('gift_refund') ?: $errors->first('membership_refund') }}</div>
    @endif
    <nav class="mb-4 flex gap-4">
        <a href="{{ route('admin.creator-economy.index', ['tab' => 'subscriptions']) }}">Subscriptions</a>
        <a href="{{ route('admin.creator-economy.index', ['tab' => 'gifts']) }}">Gifts</a>
        <a href="{{ route('admin.creator-economy.export', ['type' => $tab]) }}">Export CSV</a>
    </nav>
    @if ($tab === 'subscriptions')
        <div class="overflow-x-auto">
            <table class="w-full text-left"><thead><tr><th>Subscriber</th><th>Creator</th><th>Plan</th><th>Intent</th><th>Status</th><th>Period end</th><th>Review</th><th>Actions</th></tr></thead>
                <tbody>@forelse ($subscriptions as $membership)<tr class="border-t">
                    <td>{{ $membership->subscriber?->username }}</td><td>{{ $membership->creator?->username }}</td>
                    <td>{{ $membership->plan?->name }}</td><td>{{ $membership->paymentIntent?->uuid }}</td>
                    <td>{{ $membership->status->value }}</td><td>{{ $membership->current_period_end }}</td>
                    <td>{{ $membership->is_flagged ? $membership->flag_reason : '—' }}</td>
                    <td class="flex gap-2 py-2">
                        <form method="POST" action="{{ route('admin.creator-economy.memberships.flag', $membership) }}">@csrf @method('PATCH')
                            <input name="reason" maxlength="255" placeholder="Review reason" value="{{ $membership->is_flagged ? $membership->flag_reason : '' }}">
                            <button type="submit">{{ $membership->is_flagged ? 'Update flag' : 'Flag' }}</button>
                        </form>
                        @if ($membership->paymentIntent?->status?->value === 'succeeded')
                            <form method="POST" action="{{ route('admin.creator-economy.memberships.refund', $membership) }}">@csrf<button type="submit">Refund</button></form>
                        @endif
                    </td>
                </tr>@empty<tr><td colspan="8" class="py-5">No subscription transactions.</td></tr>@endforelse</tbody>
            </table>
        </div>
        {{ $subscriptions->appends(['tab' => $tab])->links('components.admin.pagination') }}
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left"><thead><tr><th>UUID</th><th>Sender</th><th>Creator</th><th>Gift</th><th>Amount</th><th>Status</th><th>Review</th><th>Actions</th></tr></thead>
                <tbody>@forelse ($gifts as $gift)<tr class="border-t">
                    <td>{{ $gift->uuid }}</td><td>{{ $gift->sender?->username }}</td><td>{{ $gift->recipient?->username }}</td>
                    <td>{{ $gift->gift?->name }}</td><td>{{ number_format($gift->amount_cents / 100, 2) }} {{ $gift->currency }}</td>
                    <td>{{ $gift->status->value }}</td><td>{{ $gift->is_flagged ? $gift->flag_reason : '—' }}</td>
                    <td class="flex gap-2 py-2">
                        <form method="POST" action="{{ route('admin.creator-economy.gifts.flag', $gift) }}">@csrf @method('PATCH')
                            <input name="reason" maxlength="255" placeholder="Review reason" value="{{ $gift->is_flagged ? $gift->flag_reason : '' }}">
                            <button type="submit">{{ $gift->is_flagged ? 'Update flag' : 'Flag' }}</button>
                        </form>
                        @if ($gift->status->value === 'succeeded')
                            <form method="POST" action="{{ route('admin.creator-economy.gifts.refund', $gift) }}">@csrf<button type="submit">Refund</button></form>
                        @endif
                    </td>
                </tr>@empty<tr><td colspan="8" class="py-5">No gift transactions.</td></tr>@endforelse</tbody>
            </table>
        </div>
        {{ $gifts->appends(['tab' => $tab])->links('components.admin.pagination') }}
    @endif
@endsection
