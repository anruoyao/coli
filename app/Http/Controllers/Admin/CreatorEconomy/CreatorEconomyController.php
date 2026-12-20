<?php

namespace App\Http\Controllers\Admin\CreatorEconomy;

use App\Enums\Creator\GiftTransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\GiftTransaction;
use App\Models\Membership;
use App\Services\Payment\MinorAmount;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminList;
use App\Services\CreatorEconomy\CreatorEconomyService;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\Exceptions\UnsupportedGatewayException;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CreatorEconomyController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->validate(['tab' => ['nullable', Rule::in(['subscriptions', 'gifts'])]])['tab'] ?? 'subscriptions';
        $subscriptions = Membership::with(['subscriber', 'creator', 'plan', 'paymentIntent'])->latest()->paginate(20, pageName: 'subscription_page');
        $gifts = GiftTransaction::with(['sender', 'recipient', 'gift', 'paymentIntent'])->latest()->paginate(20, pageName: 'gift_page');

        return view('apps.mpa.admin.creator-economy.index', compact('tab', 'subscriptions', 'gifts'));
    }

    public function flagGift(Request $request, GiftTransaction $transaction, CreatorEconomyService $economy)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        DB::transaction(function () use ($transaction, $data, $economy) {
            $locked = GiftTransaction::lockForUpdate()->findOrFail($transaction->id);
            $before = ['is_flagged' => $locked->is_flagged, 'flag_reason' => $locked->flag_reason];
            $economy->flagGift($locked, $data['reason'] ?? null);
            AdminAudit::record('creator_economy', ($data['reason'] ?? null) ? 'gift_flagged' : 'gift_unflagged',
                'gift_transaction', $locked->id, ['before' => $before, 'after' => ['reason' => $data['reason'] ?? null]]);
        });

        return back()->with('creator_economy_status', __('admin/trade_ui.economy.gift_review_saved'));
    }

    public function flagMembership(Request $request, Membership $membership, CreatorEconomyService $economy)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        DB::transaction(function () use ($membership, $data, $economy) {
            $locked = Membership::lockForUpdate()->findOrFail($membership->id);
            $before = ['is_flagged' => $locked->is_flagged, 'flag_reason' => $locked->flag_reason];
            $economy->flagMembership($locked, $data['reason'] ?? null);
            AdminAudit::record('creator_economy', ($data['reason'] ?? null) ? 'membership_flagged' : 'membership_unflagged',
                'membership', $locked->id, ['before' => $before, 'after' => ['reason' => $data['reason'] ?? null]]);
        });

        return back()->with('creator_economy_status', __('admin/trade_ui.economy.membership_review_saved'));
    }

    public function refundMembership(Membership $membership, PaymentService $payments)
    {
        $membership->load(['paymentIntent', 'creator.wallet']);
        abort_unless($membership->paymentIntent !== null && $membership->paymentIntent->status === \App\Enums\Payment\IntentStatus::Succeeded, 409);
        $wallet = $membership->creator?->wallet;
        $amountCents = (int) round($membership->paymentIntent->amount * (float) config('creator.revenue_share', 0.8), 0, PHP_ROUND_HALF_UP);
        abort_unless($wallet !== null && $wallet->currency === $membership->paymentIntent->currency
            && $wallet->balance->canAfford(MinorAmount::decimal($amountCents)), 409,
            __('admin/trade_ui.economy.membership_balance_short'));
        $operationId = (string) Str::uuid();

        try {
            $refund = $payments->refund($membership->paymentIntent, reason: 'Creator economy membership refund', operationId: $operationId);
        } catch (PaymentOperationException|GatewayNotConfiguredException|UnsupportedGatewayException $exception) {
            AdminAudit::record('creator_economy', 'membership_refund_rejected', 'membership', $membership->id, ['reason' => $exception->getMessage()]);

            return back()->withErrors(['membership_refund' => $exception->getMessage()]);
        }
        AdminAudit::record('creator_economy', 'membership_refund_requested', 'membership', $membership->id, [
            'operation_id' => $operationId, 'refund_id' => $refund->id, 'status' => $refund->status->value,
        ]);

        return back()->with('creator_economy_status', __('admin/trade_ui.economy.membership_refund_status', [
            'status' => __('admin/trade_ui.status.'.$refund->status->value),
        ]));
    }

    public function refundGift(GiftTransaction $transaction, PaymentService $payments, CreatorEconomyService $economy)
    {
        $transaction->load(['paymentIntent', 'recipient.wallet']);
        abort_unless($transaction->status === GiftTransactionStatus::SUCCEEDED && $transaction->paymentIntent !== null, 409);
        $creatorWallet = $transaction->recipient?->wallet;
        abort_unless($creatorWallet !== null && $creatorWallet->currency === $transaction->currency
            && $creatorWallet->balance->canAfford(MinorAmount::decimal($economy->creatorAmount($transaction->amount_cents))), 409,
            __('admin/trade_ui.economy.gift_balance_short'));
        $operationId = (string) Str::uuid();

        try {
            $refund = $payments->refund($transaction->paymentIntent, reason: 'Creator economy gift refund', operationId: $operationId);
        } catch (PaymentOperationException|GatewayNotConfiguredException|UnsupportedGatewayException $exception) {
            AdminAudit::record('creator_economy', 'gift_refund_rejected', 'gift_transaction', $transaction->id, ['reason' => $exception->getMessage()]);

            return back()->withErrors(['gift_refund' => $exception->getMessage()]);
        }
        if ($refund->status->value === 'succeeded') {
            $economy->reverseGiftEarnings($transaction->paymentIntent);
        }
        AdminAudit::record('creator_economy', 'gift_refund_requested', 'gift_transaction', $transaction->id, [
            'operation_id' => $operationId,
            'refund_id' => $refund->id,
            'status' => $refund->status->value,
        ]);

        return back()->with('creator_economy_status', __('admin/trade_ui.economy.gift_refund_status', [
            'status' => __('admin/trade_ui.status.'.$refund->status->value),
        ]));
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->validate(['type' => ['required', Rule::in(['subscriptions', 'gifts'])]])['type'];
        AdminAudit::record('creator_economy', 'ledger_exported', changes: ['type' => $type]);
        if ($type === 'subscriptions') {
            $query = Membership::with(['subscriber', 'creator', 'plan', 'paymentIntent'])->latest('id');
            return AdminList::csv('creator-subscriptions.csv', ['ID', 'Subscriber', 'Creator', 'Plan', 'Status', 'Amount cents', 'Currency', 'Created at'],
                $query->lazyById()->map(fn (Membership $membership) => [$membership->id, $membership->subscriber?->username,
                    $membership->creator?->username, $membership->plan?->name, $membership->status->value,
                    $membership->paymentIntent?->amount, $membership->paymentIntent?->currency, $membership->created_at]));
        }

        $query = GiftTransaction::with(['sender', 'recipient', 'gift'])->latest('id');
        return AdminList::csv('creator-gifts.csv', ['UUID', 'Sender', 'Creator', 'Gift', 'Amount cents', 'Currency', 'Status', 'Flagged', 'Created at'],
            $query->lazyById()->map(fn (GiftTransaction $gift) => [$gift->uuid, $gift->sender?->username, $gift->recipient?->username,
                $gift->gift?->name, $gift->amount_cents, $gift->currency, $gift->status->value, $gift->is_flagged ? 'yes' : 'no', $gift->created_at]));
    }
}
