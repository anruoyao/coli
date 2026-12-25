@extends('adminLayout::index')

@section('pageContent')
    <x-admin.title titleText="作者提现 #{{ $withdrawal->id }}"></x-admin.title>
    <div class="mb-4">
        <a class="underline" href="{{ route('admin.cashouts.creators.index') }}">返回作者提现列表</a>
    </div>
    @if(session('status'))<div class="mb-4 rounded border p-3">{{ session('status') }}</div>@endif
    @php($hasPendingReview = isset($pendingReviewId) && $pendingReviewId !== null)
    @if($hasPendingReview)
        <div class="mb-4 rounded border p-3" role="status">
            此提现决定正在等待另一位管理员复核。
            <a class="underline" href="{{ route('admin.reviews.index') }}">查看复核队列</a>
        </div>
    @endif
    <x-content>
        <div class="mb-5">
            <x-entity.header avatarUrl="{{ $withdrawal->user->avatar_url }}" name="{{ $withdrawal->user->name }}" caption="{{ $withdrawal->user->caption }}" />
        </div>
        <x-line-table.table>
            @foreach(['金额' => '¥'.number_format((float)$withdrawal->amount, 2), '手续费' => '¥'.number_format((float)$withdrawal->fee, 2), '实付' => '¥'.number_format((float)$withdrawal->to_pay, 2), '渠道' => $withdrawal->method, '状态' => $withdrawal->status, '申请时间' => $withdrawal->created_at->format('Y-m-d H:i:s')] as $label => $value)
                <x-line-table.row><x-slot:labelText>{{ $label }}</x-slot:labelText><x-slot:labelValue>{{ $value }}</x-slot:labelValue></x-line-table.row>
            @endforeach
            @if($withdrawal->wechat_account)
                <x-line-table.row><x-slot:labelText>微信账号</x-slot:labelText><x-slot:labelValue>{{ $withdrawal->wechat_account }}</x-slot:labelValue></x-line-table.row>
            @endif
            @if($withdrawal->alipay_account)
                <x-line-table.row><x-slot:labelText>支付宝账号</x-slot:labelText><x-slot:labelValue>{{ $withdrawal->alipay_account }}</x-slot:labelValue></x-line-table.row>
            @endif
            @if($withdrawal->alipay_real_name)
                <x-line-table.row><x-slot:labelText>支付宝实名</x-slot:labelText><x-slot:labelValue>{{ $withdrawal->alipay_real_name }}</x-slot:labelValue></x-line-table.row>
            @endif
        </x-line-table.table>
        @if($withdrawal->qr_code_path)
            <div class="my-5"><div class="mb-2 font-semibold">收款二维码（仅财务可见）</div>
                <img src="{{ route('admin.cashouts.creators.qr', $withdrawal->id) }}" alt="收款二维码" class="max-h-96 max-w-full rounded border">
            </div>
        @endif
        @if($withdrawal->status === 'rejected')<p class="mt-4">拒绝原因：{{ $withdrawal->rejection_reason }}</p>@endif
        @if($withdrawal->status === 'paid')<p class="mt-4">付款流水：{{ $withdrawal->payment_reference }}</p>@endif

        @if($withdrawal->status === 'pending' && auth()->user()->can('admin.finance.manage') && !$hasPendingReview)
            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <form method="POST" action="{{ route('admin.cashouts.creators.reject', $withdrawal->id) }}" class="space-y-3">@csrf
                    <label class="block font-semibold" for="reason">拒绝原因</label>
                    <textarea id="reason" name="reason" required maxlength="1000" class="w-full rounded border p-3">{{ old('reason') }}</textarea>
                    @error('reason')<p class="text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded border px-4 py-2" type="submit">拒绝并退回余额</button>
                </form>
                <form method="POST" action="{{ route('admin.cashouts.creators.paid', $withdrawal->id) }}" class="space-y-3">@csrf
                    <label class="block font-semibold" for="payment_reference">付款流水号 / 凭证编号</label>
                    <input id="payment_reference" name="payment_reference" required maxlength="190" class="w-full rounded border p-3" value="{{ old('payment_reference') }}">
                    <label class="flex items-start gap-2"><input type="checkbox" name="recipient_verified" value="1" required><span>我已核实收款账号 / 二维码归属，并已在外部渠道人工完成付款。</span></label>
                    @error('recipient_verified')<p class="text-red-600">{{ $message }}</p>@enderror
                    <button class="rounded border px-4 py-2" type="submit">确认人工付款完成</button>
                </form>
            </div>
        @endif
    </x-content>
@endsection
