@extends('adminLayout::index')

@section('pageContent')
    <x-page-title titleText="确认退款" />
    <dl class="my-4 grid grid-cols-2 gap-2">
        <dt>支付意图</dt><dd>{{ $intent->uuid }}</dd>
        <dt>退款金额</dt><dd>{{ \App\Services\Payment\MinorAmount::decimal((int) $input['amount']) }} {{ $intent->currency }}</dd>
        <dt>退款原因</dt><dd>{{ $input['reason'] }}</dd>
    </dl>
    <form method="POST" action="{{ route('admin.payments.refunds.store', $intent->uuid) }}" class="flex gap-3">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <button type="submit" class="btn btn-primary">确认退款</button>
        <a href="{{ route('admin.payments.intents.show', $intent->uuid) }}">返回详情</a>
    </form>
@endsection
