@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="确认退款" />
    <section class="admin-panel">
        <dl class="admin-detail-facts mb-4 grid grid-cols-2 gap-2">
            <dt>支付意图</dt><dd>{{ $intent->uuid }}</dd>
            <dt>退款金额</dt><dd>{{ \App\Services\Payment\MinorAmount::decimal((int) $input['amount']) }} {{ $intent->currency }}</dd>
            <dt>退款原因</dt><dd>{{ $input['reason'] }}</dd>
        </dl>
        <form method="POST" action="{{ route('admin.payments.refunds.store', $intent->uuid) }}" class="flex flex-wrap gap-3">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-admin.button type="submit" variant="danger">确认退款</x-admin.button>
            <a class="admin-ops-button" href="{{ route('admin.payments.intents.show', $intent->uuid) }}">返回详情</a>
        </form>
    </section>
@endsection
