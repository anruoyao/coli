<?php

namespace App\Services\CreatorEconomy;

use App\Enums\Creator\GiftTransactionStatus;
use App\Enums\Creator\MembershipPlanStatus;
use App\Enums\Creator\MembershipStatus;
use App\Enums\Payment\IntentStatus;
use App\Enums\Wallet\TransactionDirection;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionType;
use App\Models\Gift;
use App\Models\GiftTransaction;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PaymentIntent;
use App\Models\Post;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\MinorAmount;
use App\Services\Payment\PaymentService;
use App\Services\Payment\Exceptions\PaymentOperationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreatorEconomyService
{
    public function __construct(private PaymentService $payments) {}

    public function subscribe(User $subscriber, User $creator, MembershipPlan $plan): PaymentIntent
    {
        return DB::transaction(function () use ($subscriber, $creator, $plan): PaymentIntent {
            // Serializing on the buyer prevents concurrent requests from opening multiple live checkouts.
            User::whereKey($subscriber->id)->lockForUpdate()->firstOrFail();
            $plan = MembershipPlan::query()->lockForUpdate()->findOrFail($plan->id);
            if ($subscriber->id === $creator->id || $plan->user_id !== $creator->id) {
                throw ValidationException::withMessages(['plan' => 'You cannot subscribe to yourself.']);
            }
            if (Membership::entitled($subscriber->id, $creator->id)->exists()) {
                throw ValidationException::withMessages(['membership' => 'You already have an active membership for this creator.']);
            }
            $pending = PaymentIntent::where('user_id', $subscriber->id)->where('status', IntentStatus::Pending)
                ->where('metadata->request->purpose', 'membership')
                ->where('metadata->request->creator_id', $creator->id)->latest('id')->first();
            if ($pending !== null) {
                if ((int) data_get($pending->metadata, 'request.plan_id') === $plan->id) {
                    return $pending;
                }
                throw ValidationException::withMessages(['membership' => 'Finish or cancel the pending checkout before selecting another plan.']);
            }
            if ($plan->status !== MembershipPlanStatus::ACTIVE || $plan->currency !== 'CNY') {
                throw ValidationException::withMessages(['plan' => 'This membership plan is unavailable.']);
            }
            $this->assertCreatorWalletCredit($creator, $this->creatorAmount($plan->price_cents), $plan->currency);

            $intent = $this->payments->createIntent($subscriber, new PaymentIntentData(
                amount: $plan->price_cents,
                currency: $plan->currency,
                description: 'Membership: '.$plan->name,
                metadata: [
                    'purpose' => 'membership',
                    'plan_id' => $plan->id,
                    'plan_interval' => $plan->interval->value,
                    'creator_id' => $creator->id,
                    'subscriber_id' => $subscriber->id,
                ],
            ));

            $this->completeSandboxIntent($intent);

            return $intent->refresh();
        });
    }

    public function sendGift(User $sender, Post $post, Gift $gift, ?string $message = null, ?string $idempotencyKey = null): GiftTransaction
    {
        return DB::transaction(function () use ($sender, $post, $gift, $message, $idempotencyKey): GiftTransaction {
            if ($idempotencyKey !== null) {
                User::whereKey($sender->id)->lockForUpdate()->firstOrFail();
                $prior = GiftTransaction::where('from_user_id', $sender->id)->where('idempotency_key', $idempotencyKey)->first();
                if ($prior !== null) {
                    if ($prior->post_id !== $post->id || $prior->gift_id !== $gift->id || $prior->message !== $message) {
                        throw ValidationException::withMessages(['idempotency_key' => '请重新发起这笔打赏。']);
                    }

                    return $prior;
                }
            }

            return $this->createGiftCheckout($sender, $post, $gift, $message, $idempotencyKey);
        });
    }

    private function createGiftCheckout(User $sender, Post $post, Gift $gift, ?string $message, ?string $idempotencyKey): GiftTransaction
    {
        $creator = $post->user;
        if ($sender->id === $creator->id) {
            throw ValidationException::withMessages(['post' => 'You cannot send a gift to yourself.']);
        }
        if ($gift->status->value !== 'active' || $gift->currency !== 'CNY') {
            throw ValidationException::withMessages(['gift' => 'This gift is unavailable.']);
        }
        if ($gift->currency !== $this->walletCurrency($sender) || $gift->currency !== $this->walletCurrency($creator)) {
            throw ValidationException::withMessages(['gift' => 'This gift currency does not match the sender and creator wallets.']);
        }
        $this->assertCreatorWalletCredit($creator, $this->creatorAmount($gift->price_cents), $gift->currency);

        $uuid = (string) Str::uuid();
        $transaction = GiftTransaction::create([
            'uuid' => $uuid,
            'from_user_id' => $sender->id,
            'to_user_id' => $creator->id,
            'post_id' => $post->id,
            'gift_id' => $gift->id,
            'amount_cents' => $gift->price_cents,
            'currency' => $gift->currency,
            'status' => GiftTransactionStatus::PENDING,
            'message' => $message,
            'idempotency_key' => $idempotencyKey,
        ]);

        try {
            $intent = $this->payments->createIntent($sender, new PaymentIntentData(
                amount: $gift->price_cents,
                currency: $gift->currency,
                description: 'Gift: '.$gift->name,
                metadata: [
                    'purpose' => 'gift',
                    'gift_uuid' => $uuid,
                    'from_user_id' => $sender->id,
                    'to_user_id' => $creator->id,
                    'post_id' => $post->id,
                    'gift_id' => $gift->id,
                    'message' => $message,
                ],
            ));
        } catch (\Throwable $exception) {
            $transaction->update(['status' => GiftTransactionStatus::FAILED]);
            throw $exception;
        }

        $transaction->update(['payment_intent_id' => $intent->id]);
        if ($intent->status === IntentStatus::Failed) {
            $this->closeUnpaidGift($intent);
        }
        $this->completeSandboxIntent($intent);
        $transaction->refresh();

        return $transaction;
    }

    public function closeUnpaidGift(PaymentIntent $intent): void
    {
        GiftTransaction::where('payment_intent_id', $intent->id)->where('status', GiftTransactionStatus::PENDING)
            ->update(['status' => GiftTransactionStatus::FAILED]);
    }

    public function completeSandboxIntent(PaymentIntent $intent): void
    {
        if ($intent->gateway !== 'sandbox' || config('payments.gateways.sandbox.outcome') !== 'succeeded') {
            return;
        }

        DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            if ($locked->status === IntentStatus::Pending) {
                $locked->update(['status' => IntentStatus::Succeeded, 'paid_at' => now()]);
            }
        });

        $this->settlePaidIntent($intent->refresh());
    }

    public function settlePaidIntent(PaymentIntent $intent): void
    {
        if (! $intent->status->isPaid()) {
            return;
        }

        DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            $metadata = (array) data_get($locked->metadata, 'request', []);
            $purpose = $metadata['purpose'] ?? null;

            if ($purpose === 'membership') {
                $this->settleMembership($locked, $metadata);
            } elseif ($purpose === 'gift') {
                $this->settleGift($locked, $metadata);
            }
        });
    }

    public function cancelMembership(User $subscriber, Membership $membership): Membership
    {
        abort_unless($membership->user_id === $subscriber->id, 404);
        if ($membership->status === MembershipStatus::ACTIVE) {
            $membership->update([
                'status' => MembershipStatus::CANCELED,
                'canceled_at' => now(),
            ]);
        }

        return $membership->refresh();
    }

    public function resumeMembership(User $subscriber, Membership $membership): Membership
    {
        abort_unless($membership->user_id === $subscriber->id, 404);
        if ($membership->current_period_end->isPast()) {
            throw ValidationException::withMessages(['membership' => 'This membership period has ended.']);
        }
        if ($membership->status === MembershipStatus::CANCELED) {
            $membership->update([
                'status' => MembershipStatus::ACTIVE,
                'canceled_at' => null,
            ]);
        }

        return $membership->refresh();
    }

    public function expireMemberships(): int
    {
        $count = 0;
        Membership::whereIn('status', [MembershipStatus::ACTIVE, MembershipStatus::CANCELED])
            ->where('current_period_end', '<=', now())
            ->chunkById(100, function ($memberships) use (&$count) {
                foreach ($memberships as $membership) {
                    DB::transaction(function () use ($membership, &$count) {
                        $locked = Membership::lockForUpdate()->find($membership->id);
                        if ($locked === null || ! in_array($locked->status, [MembershipStatus::ACTIVE, MembershipStatus::CANCELED], true) || $locked->current_period_end->isFuture()) {
                            return;
                        }
                        $locked->update(['status' => MembershipStatus::EXPIRED]);
                        $locked->subscriber?->notify(new \App\Notifications\User\MembershipExpiredNotification($locked));
                        $count++;
                    });
                }
            });

        return $count;
    }

    public function canViewMembersOnly(?User $viewer, int $creatorId): bool
    {
        return $viewer !== null && ($viewer->id === $creatorId || Membership::entitled($viewer->id, $creatorId)->exists());
    }

    public function dashboard(User $creator): array
    {
        $start = now()->startOfMonth();
        $giftQuery = GiftTransaction::where('to_user_id', $creator->id)->where('status', GiftTransactionStatus::SUCCEEDED);
        $membershipQuery = Membership::where('creator_id', $creator->id)->whereNotNull('payment_intent_id');
        $currentGift = (clone $giftQuery)->where('created_at', '>=', $start);
        $currentMembership = (clone $membershipQuery)->where('memberships.created_at', '>=', $start);

        $subscriptionIncome = fn ($query) => (int) $query->join('payment_intents', 'payment_intents.id', '=', 'memberships.payment_intent_id')
            ->where('payment_intents.status', IntentStatus::Succeeded)->sum('payment_intents.amount');
        $subscriptionTotal = $subscriptionIncome($membershipQuery);
        $subscriptionMonth = $subscriptionIncome($currentMembership);
        $giftTotal = (int) (clone $giftQuery)->sum('amount_cents');
        $giftMonth = (int) $currentGift->sum('amount_cents');
        $share = (float) config('creator.revenue_share', 0.8);
        $pendingGiftCents = (int) GiftTransaction::where('to_user_id', $creator->id)
            ->where('status', GiftTransactionStatus::PENDING)->sum('amount_cents');
        $pendingMembershipCents = (int) PaymentIntent::query()->where('status', IntentStatus::Pending)
            ->where('metadata->request->purpose', 'membership')
            ->where('metadata->request->creator_id', $creator->id)->sum('amount');

        $giftTransactions = GiftTransaction::with(['sender:id,first_name,last_name,username', 'gift:id,name,icon'])
            ->where('to_user_id', $creator->id)->where('status', GiftTransactionStatus::SUCCEEDED)
            ->latest()->limit(20)->get()->map(fn (GiftTransaction $gift) => [
                'type' => 'gift', 'uuid' => $gift->uuid, 'amount_cents' => $gift->amount_cents,
                'creator_amount_cents' => $this->creatorAmount($gift->amount_cents), 'currency' => $gift->currency,
                'supporter' => $gift->sender?->username, 'label' => $gift->gift?->name, 'created_at' => $gift->created_at?->toIso8601String(),
            ]);
        $subscriptionTransactions = Membership::with(['subscriber:id,username', 'plan', 'paymentIntent'])
            ->where('creator_id', $creator->id)->whereNotNull('payment_intent_id')
            ->whereHas('paymentIntent', fn ($query) => $query->where('status', IntentStatus::Succeeded))
            ->latest()->limit(20)->get()->map(fn (Membership $membership) => [
                'type' => 'subscription', 'uuid' => $membership->paymentIntent->uuid,
                'amount_cents' => $membership->paymentIntent->amount,
                'creator_amount_cents' => $this->creatorAmount($membership->paymentIntent->amount),
                'currency' => $membership->paymentIntent->currency,
                'supporter' => $membership->subscriber?->username, 'label' => $membership->plan?->name,
                'created_at' => $membership->created_at?->toIso8601String(),
            ]);
        $transactions = $giftTransactions->concat($subscriptionTransactions)
            ->sortByDesc('created_at')->take(20)->values();

        $giftSupporters = GiftTransaction::query()
            ->selectRaw('from_user_id as user_id, SUM(amount_cents) as amount_cents')
            ->where('to_user_id', $creator->id)->where('status', GiftTransactionStatus::SUCCEEDED)
            ->groupBy('from_user_id');
        $subscriptionSupporters = DB::table('memberships')
            ->join('payment_intents', 'payment_intents.id', '=', 'memberships.payment_intent_id')
            ->selectRaw('memberships.user_id as user_id, SUM(payment_intents.amount) as amount_cents')
            ->where('memberships.creator_id', $creator->id)->where('payment_intents.status', IntentStatus::Succeeded)
            ->groupBy('memberships.user_id');
        $supporterTotals = DB::query()->fromSub($giftSupporters->unionAll($subscriptionSupporters), 'supporter_income')
            ->selectRaw('user_id, SUM(amount_cents) as amount_cents')->groupBy('user_id')
            ->orderByDesc('amount_cents')->limit(10)->get();
        $supporterUsers = User::whereIn('id', $supporterTotals->pluck('user_id'))->get()->keyBy('id');
        $topSupporters = $supporterTotals->map(fn ($row) => [
            'user' => $supporterUsers->get($row->user_id)?->only(['id', 'username', 'first_name', 'last_name']),
            'amount_cents' => (int) $row->amount_cents,
        ]);

        return [
            'month' => [
                'income_cents' => $this->creatorAmount($subscriptionMonth + $giftMonth),
                'subscription_cents' => $this->creatorAmount($subscriptionMonth),
                'gift_cents' => $this->creatorAmount($giftMonth),
            ],
            'total' => [
                'income_cents' => $this->creatorAmount($subscriptionTotal + $giftTotal),
                'subscription_cents' => $this->creatorAmount($subscriptionTotal),
                'gift_cents' => $this->creatorAmount($giftTotal),
            ],
            'pending_cents' => $this->creatorAmount($pendingGiftCents + $pendingMembershipCents),
            'currency' => $this->walletCurrency($creator),
            'revenue_share' => $share,
            'recent_transactions' => $transactions->values()->all(),
            'top_supporters' => $topSupporters->values()->all(),
        ];
    }


    public function reverseGiftEarnings(PaymentIntent $intent): void
    {
        DB::transaction(function () use ($intent) {
            $transaction = GiftTransaction::where('payment_intent_id', $intent->id)->lockForUpdate()->first();
            if ($transaction === null || $transaction->status === GiftTransactionStatus::REFUNDED) {
                return;
            }
            $wallet = Wallet::where('user_id', $transaction->to_user_id)->orderBy('id')->lockForUpdate()->first();
            $amountCents = $this->creatorAmount($transaction->amount_cents);
            $existing = $wallet?->transactions()->where('transaction_type', TransactionType::PAYMENT)
                ->where('direction', TransactionDirection::OUTGOING)
                ->where('metadata->reference_id', $transaction->uuid)->lockForUpdate()->first();
            if ($existing !== null) {
                $transaction->update(['status' => GiftTransactionStatus::REFUNDED, 'refunded_at' => now()]);
                return;
            }
            if ($wallet === null || $wallet->currency !== $transaction->currency) {
                $transaction->update(['is_flagged' => true, 'flag_reason' => 'Creator wallet is unavailable during refund.', 'flagged_at' => now()]);
                return;
            }
            $balance = MinorAmount::parse((string) $wallet->getRawOriginal('balance'));
            if ($balance < $amountCents) {
                $transaction->update(['is_flagged' => true, 'flag_reason' => 'Creator balance is insufficient to reverse refunded gift.', 'flagged_at' => now()]);
                return;
            }
            $wallet->update(['balance' => MinorAmount::decimal($balance - $amountCents)]);
            $wallet->transactions()->create([
                'amount' => MinorAmount::decimal($amountCents),
                'transaction_type' => TransactionType::PAYMENT,
                'status' => TransactionStatus::COMPLETED,
                'direction' => TransactionDirection::OUTGOING,
                'commission' => (1 - (float) config('creator.revenue_share', 0.8)) * 100,
                'currency' => $transaction->currency,
                'metadata' => ['reference_id' => $transaction->uuid, 'source' => 'gift_refund'],
            ]);
            $transaction->update(['status' => GiftTransactionStatus::REFUNDED, 'refunded_at' => now()]);
        });
    }


    public function reverseMembershipEarnings(PaymentIntent $intent): void
    {
        DB::transaction(function () use ($intent) {
            $membership = Membership::where('payment_intent_id', $intent->id)->lockForUpdate()->first();
            if ($membership === null) {
                return;
            }
            $wallet = Wallet::where('user_id', $membership->creator_id)->orderBy('id')->lockForUpdate()->first();
            $amountCents = $this->creatorAmount($intent->amount);
            $existing = $wallet?->transactions()->where('transaction_type', TransactionType::PAYMENT)
                ->where('direction', TransactionDirection::OUTGOING)
                ->where('metadata->reference_id', $intent->uuid)->lockForUpdate()->first();
            if ($existing !== null) {
                $membership->update(['status' => MembershipStatus::CANCELED, 'current_period_end' => now(), 'canceled_at' => now()]);
                return;
            }
            if ($wallet === null || $wallet->currency !== $intent->currency
                || MinorAmount::parse((string) $wallet->getRawOriginal('balance')) < $amountCents) {
                $membership->update([
                    'is_flagged' => true,
                    'flag_reason' => 'Creator balance cannot cover the refunded subscription.',
                    'flagged_at' => now(),
                ]);
                return;
            }
            $balance = MinorAmount::parse((string) $wallet->getRawOriginal('balance'));
            $wallet->update(['balance' => MinorAmount::decimal($balance - $amountCents)]);
            $wallet->transactions()->create([
                'amount' => MinorAmount::decimal($amountCents),
                'transaction_type' => TransactionType::PAYMENT,
                'status' => TransactionStatus::COMPLETED,
                'direction' => TransactionDirection::OUTGOING,
                'commission' => (1 - (float) config('creator.revenue_share', 0.8)) * 100,
                'currency' => $intent->currency,
                'metadata' => ['reference_id' => $intent->uuid, 'source' => 'membership_refund'],
            ]);
            $membership->update(['status' => MembershipStatus::CANCELED, 'current_period_end' => now(), 'canceled_at' => now()]);
        });
    }

    public function flagMembership(Membership $membership, ?string $reason): Membership
    {
        $membership->update([
            'is_flagged' => $reason !== null,
            'flag_reason' => $reason,
            'flagged_at' => $reason !== null ? now() : null,
        ]);

        return $membership->refresh();
    }

    public function flagGift(GiftTransaction $transaction, ?string $reason): GiftTransaction
    {
        $transaction->update([
            'is_flagged' => $reason !== null,
            'flag_reason' => $reason,
            'flagged_at' => $reason !== null ? now() : null,
        ]);

        return $transaction->refresh();
    }

    public function exportRows(User $creator): iterable
    {
        foreach (GiftTransaction::with(['sender:id,username', 'gift:id,name'])
            ->where('to_user_id', $creator->id)->where('status', GiftTransactionStatus::SUCCEEDED)->lazyById() as $gift) {
            yield [
                'gift', $gift->amount_cents, $this->creatorAmount($gift->amount_cents), $gift->currency,
                $gift->sender?->username, $gift->gift?->name, $gift->created_at?->toIso8601String(),
            ];
        }

        foreach (Membership::with(['subscriber:id,username', 'plan', 'paymentIntent'])
            ->where('creator_id', $creator->id)->whereNotNull('payment_intent_id')
            ->whereHas('paymentIntent', fn ($query) => $query->where('status', IntentStatus::Succeeded))
            ->lazyById() as $membership) {
            yield [
                'subscription', $membership->paymentIntent->amount, $this->creatorAmount($membership->paymentIntent->amount),
                $membership->paymentIntent->currency, $membership->subscriber?->username, $membership->plan?->name,
                $membership->created_at?->toIso8601String(),
            ];
        }
    }

    public function creatorAmount(int $amountCents): int
    {
        return (int) round($amountCents * (float) config('creator.revenue_share', 0.8), 0, PHP_ROUND_HALF_UP);
    }

    private function settleMembership(PaymentIntent $intent, array $metadata): void
    {
        if (Membership::where('payment_intent_id', $intent->id)->exists()) {
            return;
        }
        $plan = MembershipPlan::find($metadata['plan_id'] ?? 0);
        if ($plan === null) {
            throw new ModelNotFoundException('Membership plan not found.');
        }
        $interval = $metadata['plan_interval'] ?? $plan->interval->value;
        $periodEnd = $interval === 'year' ? now()->addYearNoOverflow() : now()->addMonthNoOverflow();
        $membership = Membership::create([
            'user_id' => $metadata['subscriber_id'],
            'creator_id' => $metadata['creator_id'],
            'plan_id' => $plan->id,
            'status' => MembershipStatus::ACTIVE,
            'started_at' => now(),
            'current_period_end' => $periodEnd,
            'payment_intent_id' => $intent->id,
        ]);
        $this->creditCreator($membership->creator, $this->creatorAmount($intent->amount), $intent->currency, $intent->uuid, [
            'source' => 'membership', 'membership_id' => $membership->id,
        ]);
    }

    private function settleGift(PaymentIntent $intent, array $metadata): void
    {
        $giftUuid = $metadata['gift_uuid'] ?? null;
        $transaction = GiftTransaction::where(function ($query) use ($intent, $giftUuid) {
            $query->where('payment_intent_id', $intent->id);
            if ($giftUuid !== null) {
                $query->orWhere('uuid', $giftUuid);
            }
        })->lockForUpdate()->first();
        if ($transaction === null) {
            $transaction = GiftTransaction::create([
                'uuid' => $metadata['gift_uuid'] ?? (string) Str::uuid(),
                'from_user_id' => $metadata['from_user_id'],
                'to_user_id' => $metadata['to_user_id'],
                'post_id' => $metadata['post_id'] ?? null,
                'gift_id' => $metadata['gift_id'],
                'amount_cents' => $intent->amount,
                'currency' => $intent->currency,
                'status' => GiftTransactionStatus::PENDING,
                'payment_intent_id' => $intent->id,
                'message' => $metadata['message'] ?? null,
            ]);
        }
        if ($transaction->status === GiftTransactionStatus::SUCCEEDED) {
            if ($transaction->payment_intent_id === null) {
                $transaction->update(['payment_intent_id' => $intent->id]);
            }
            return;
        }
        $transaction->update(['payment_intent_id' => $intent->id, 'status' => GiftTransactionStatus::SUCCEEDED]);
        $this->creditCreator($transaction->recipient, $this->creatorAmount($transaction->amount_cents), $transaction->currency,
            $transaction->uuid, ['source' => 'gift', 'gift_transaction_id' => $transaction->id]);
    }

    private function creditCreator(User $creator, int $amountCents, string $currency, string $reference, array $metadata): void
    {
        $wallet = Wallet::where('user_id', $creator->id)->orderBy('id')->lockForUpdate()->firstOrFail();
        if ($wallet->currency !== $currency) {
            throw new PaymentOperationException('Creator wallet currency does not match the payment.');
        }
        if ($wallet->transactions()->where('transaction_type', TransactionType::PAYMENT)
            ->where('metadata->reference_id', $reference)->lockForUpdate()->exists()) {
            return;
        }
        $balance = MinorAmount::parse((string) $wallet->getRawOriginal('balance'));
        $newBalance = $balance + $amountCents;
        if ($newBalance > MinorAmount::WALLET_MAX) {
            throw new PaymentOperationException('Creator wallet balance is outside the supported range.');
        }
        $wallet->update(['balance' => MinorAmount::decimal($newBalance)]);
        $wallet->transactions()->create([
            'amount' => MinorAmount::decimal($amountCents),
            'transaction_type' => TransactionType::PAYMENT,
            'status' => TransactionStatus::COMPLETED,
            'direction' => TransactionDirection::INCOMING,
            'commission' => (1 - (float) config('creator.revenue_share', 0.8)) * 100,
            'currency' => $currency,
            'metadata' => ['reference_id' => $reference] + $metadata,
        ]);
    }

    private function assertCreatorWalletCredit(User $creator, int $amountCents, string $currency): void
    {
        $wallet = Wallet::where('user_id', $creator->id)->orderBy('id')->first();
        if ($wallet === null || $wallet->currency !== $currency) {
            throw ValidationException::withMessages(['currency' => 'Creator wallet currency does not match the payment.']);
        }
        if (MinorAmount::parse((string) $wallet->getRawOriginal('balance')) + $amountCents > MinorAmount::WALLET_MAX) {
            throw ValidationException::withMessages(['wallet' => 'Creator wallet balance cannot accept this payment.']);
        }
    }

    private function walletCurrency(User $user): string
    {
        return (string) $user->wallet()->orderBy('id')->value('currency');
    }
}
