<?php

namespace App\Services\Commissions;

use App\Enums\Payment\IntentStatus;
use App\Enums\Wallet\TransactionDirection;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionType;
use App\Models\CommissionDispute;
use App\Models\CommissionDelivery;
use App\Models\CommissionOffer;
use App\Models\CommissionOrder;
use App\Models\CommissionRequest;
use App\Models\CommissionReview;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\User\Commissions\CommissionNotification;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\Exceptions\PaymentOperationException;
use App\Services\Payment\MinorAmount;
use App\Services\Payment\PaymentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CommissionService
{
    public function __construct(private PaymentService $payments) {}

    public function createRequest(User $client, array $data): CommissionRequest
    {
        $currency = strtoupper($data['currency']);
        $this->assertWalletCurrency($client, $currency);

        return $client->commissionRequests()->create([
            'uuid' => (string) Str::uuid(),
            'title' => $data['title'],
            'brief' => $data['brief'],
            'reference_media' => $data['reference_media'] ?? [],
            'budget_min' => $data['budget_min'] ?? null,
            'budget_max' => $data['budget_max'] ?? null,
            'currency' => $currency,
            'deadline' => $data['deadline'] ?? null,
            'category' => $data['category'] ?? null,
            'status' => 'open',
        ]);
    }

    public function cancelRequest(User $client, CommissionRequest $request): CommissionRequest
    {
        return DB::transaction(function () use ($client, $request) {
            $locked = CommissionRequest::query()->lockForUpdate()->findOrFail($request->id);
            abort_unless($locked->user_id === $client->id, 404);
            $hasActiveCheckout = PaymentIntent::query()->where('metadata->request.purpose', 'commission_escrow')
                ->where('metadata->request.request_id', $locked->id)
                ->whereIn('status', [IntentStatus::Creating, IntentStatus::Pending, IntentStatus::Succeeded, IntentStatus::PartiallyRefunded])
                ->exists();
            if ($locked->status !== 'open' || $locked->order()->exists() || $hasActiveCheckout) {
                throw ValidationException::withMessages(['request' => 'Only an unmatched request can be cancelled.']);
            }

            $locked->offers()->where('status', 'pending')->update(['status' => 'rejected']);
            $locked->update(['status' => 'cancelled']);

            return $locked->refresh();
        });
    }

    public function reopenUnpaidCheckout(PaymentIntent $intent): void
    {
        if (data_get($intent->metadata, 'request.purpose') !== 'commission_escrow') {
            return;
        }

        $requestId = (int) data_get($intent->metadata, 'request.request_id');
        $offerId = (int) data_get($intent->metadata, 'request.offer_id');
        if ($requestId > 0 && $offerId > 0) {
            $this->reopenAfterPaymentFailure($requestId, $offerId);
        }
    }

    public function createOffer(User $creator, CommissionRequest $request, array $data): CommissionOffer
    {
        if ($request->user_id === $creator->id) {
            throw ValidationException::withMessages(['request' => 'You cannot offer on your own request.']);
        }

        if ($request->currency !== strtoupper($data['currency'])) {
            throw ValidationException::withMessages(['currency' => 'Offer currency must match the request.']);
        }

        $this->assertWalletCurrency($creator, $request->currency);
        $this->assertWithinBudget($request, (int) $data['price_cents']);

        return DB::transaction(function () use ($creator, $request, $data) {
            $lockedRequest = CommissionRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($lockedRequest->status !== 'open') {
                throw ValidationException::withMessages(['request' => 'This request is no longer accepting offers.']);
            }

            if (CommissionOffer::where('request_id', $lockedRequest->id)->where('creator_id', $creator->id)->exists()) {
                throw ValidationException::withMessages(['offer' => 'You have already submitted an offer for this request.']);
            }

            $offer = $lockedRequest->offers()->create([
                'uuid' => (string) Str::uuid(),
                'creator_id' => $creator->id,
                'price_cents' => (int) $data['price_cents'],
                'currency' => $lockedRequest->currency,
                'message' => $data['message'],
                'delivery_days' => (int) $data['delivery_days'],
                'status' => 'pending',
            ]);

            $lockedRequest->user->notify(new CommissionNotification('offer_received', $lockedRequest, $creator));

            return $offer;
        });
    }

    public function withdrawOffer(User $creator, CommissionOffer $offer): CommissionOffer
    {
        return DB::transaction(function () use ($creator, $offer) {
            $locked = CommissionOffer::query()->lockForUpdate()->with('request')->findOrFail($offer->id);
            abort_unless($locked->creator_id === $creator->id, 404);
            if ($locked->status !== 'pending' || $locked->request->status !== 'open') {
                throw ValidationException::withMessages(['offer' => 'This offer cannot be withdrawn.']);
            }
            $locked->update(['status' => 'withdrawn']);

            return $locked->refresh();
        });
    }

    public function acceptOffer(User $client, CommissionOffer $offer): array
    {
        $offerData = DB::transaction(function () use ($client, $offer) {
            $request = CommissionRequest::query()->lockForUpdate()->findOrFail($offer->request_id);
            $lockedOffer = CommissionOffer::query()->lockForUpdate()->findOrFail($offer->id);
            abort_unless($request->user_id === $client->id, 404);
            if ($request->status !== 'open' || $lockedOffer->status !== 'pending') {
                throw ValidationException::withMessages(['offer' => 'This offer is no longer available.']);
            }
            if ($lockedOffer->creator_id === $client->id) {
                throw ValidationException::withMessages(['offer' => 'You cannot accept your own offer.']);
            }
            $this->assertWalletCurrency($client, $lockedOffer->currency);
            $this->assertWalletCurrency($lockedOffer->creator, $lockedOffer->currency);

            $lockedOffer->update(['status' => 'accepted']);
            $request->update(['status' => 'matched']);

            return [$request, $lockedOffer];
        });

        [$request, $acceptedOffer] = $offerData;

        try {
            $intent = $this->payments->createIntent($client, new PaymentIntentData(
                amount: $acceptedOffer->price_cents,
                currency: $acceptedOffer->currency,
                description: 'Commission escrow: '.$request->title,
                metadata: [
                    'purpose' => 'commission_escrow',
                    'request_id' => $request->id,
                    'offer_id' => $acceptedOffer->id,
                    'client_id' => $client->id,
                    'creator_id' => $acceptedOffer->creator_id,
                ],
            ));
            if ($intent->status === IntentStatus::Failed) {
                $this->reopenAfterPaymentFailure($request->id, $acceptedOffer->id);
                throw new PaymentOperationException('The payment provider declined the escrow payment.');
            }
        } catch (\Throwable $exception) {
            $this->reopenAfterPaymentFailure($request->id, $acceptedOffer->id);
            throw $exception;
        }

        $this->completeSandboxIntent($intent);

        return [
            'payment_intent' => $intent->refresh(),
            'order' => CommissionOrder::where('payment_intent_id', $intent->id)->with($this->orderRelations())->first(),
        ];
    }

    public function completeSandboxIntent(PaymentIntent $intent): void
    {
        if ($intent->gateway !== 'sandbox' || config('payments.gateways.sandbox.outcome') !== 'succeeded') {
            return;
        }

        DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::query()->lockForUpdate()->findOrFail($intent->id);
            if ($locked->status === IntentStatus::Pending) {
                $locked->update(['status' => IntentStatus::Succeeded, 'paid_at' => now()]);
            }
        });

        $this->settlePaidIntent($intent->refresh());
    }

    public function settlePaidIntent(PaymentIntent $intent): ?CommissionOrder
    {
        if ($intent->status !== IntentStatus::Succeeded || data_get($intent->metadata, 'request.purpose') !== 'commission_escrow') {
            return null;
        }

        return DB::transaction(function () use ($intent) {
            $lockedIntent = PaymentIntent::query()->lockForUpdate()->findOrFail($intent->id);
            $offerId = (int) data_get($lockedIntent->metadata, 'request.offer_id');
            $requestId = (int) data_get($lockedIntent->metadata, 'request.request_id');
            $existing = CommissionOrder::where('payment_intent_id', $lockedIntent->id)->lockForUpdate()->first();
            if ($existing !== null) {
                return $existing;
            }

            $request = CommissionRequest::query()->lockForUpdate()->findOrFail($requestId);
            $offer = CommissionOffer::query()->lockForUpdate()->with('creator')->findOrFail($offerId);
            if ($request->status !== 'matched' || $offer->status !== 'accepted'
                || $request->user_id !== $lockedIntent->user_id
                || (int) data_get($lockedIntent->metadata, 'request.client_id') !== $request->user_id
                || (int) data_get($lockedIntent->metadata, 'request.creator_id') !== $offer->creator_id) {
                throw new PaymentOperationException('The accepted commission offer is no longer valid.');
            }
            if ($offer->currency !== $lockedIntent->currency || $offer->price_cents !== $lockedIntent->amount) {
                throw new PaymentOperationException('Escrow payment details do not match the accepted offer.');
            }

            $feeRate = max(0, min(1, (float) config('creator.commission_fee', 0.15)));
            $fee = min($lockedIntent->amount, (int) round($lockedIntent->amount * $feeRate, 0, PHP_ROUND_HALF_UP));
            $order = CommissionOrder::create([
                'uuid' => (string) Str::uuid(),
                'request_id' => $request->id,
                'offer_id' => $offer->id,
                'client_id' => $request->user_id,
                'creator_id' => $offer->creator_id,
                'amount_cents' => $lockedIntent->amount,
                'platform_fee_cents' => $fee,
                'status' => 'escrowed',
                'payment_intent_id' => $lockedIntent->id,
            ]);
            CommissionOffer::where('request_id', $request->id)->where('id', '!=', $offer->id)
                ->where('status', 'pending')->update(['status' => 'rejected']);
            $request->update(['status' => 'in_progress']);
            $offer->creator->notify(new CommissionNotification('offer_accepted', $request, $request->user, $order));

            return $order;
        });
    }

    public function deliver(User $creator, CommissionOrder $order, array $data): CommissionDelivery
    {
        return DB::transaction(function () use ($creator, $order, $data) {
            $locked = CommissionOrder::query()->lockForUpdate()->with('request')->findOrFail($order->id);
            abort_unless($locked->creator_id === $creator->id, 404);
            if (! in_array($locked->status, ['escrowed', 'delivered'], true)) {
                throw ValidationException::withMessages(['order' => 'This order cannot receive a delivery.']);
            }

            $delivery = $locked->deliveries()->create([
                'message' => $data['message'],
                'files' => $data['files'] ?? [],
                'created_at' => now(),
            ]);
            $locked->update([
                'status' => 'delivered',
                'delivered_at' => now(),
                'auto_release_at' => now()->addDays(7),
            ]);
            $locked->request->update(['status' => 'delivered']);
            $locked->client->notify(new CommissionNotification('delivered', $locked->request, $creator, $locked));

            return $delivery;
        });
    }

    public function acceptDelivery(User $client, CommissionOrder $order): CommissionOrder
    {
        abort_unless($order->client_id === $client->id, 404);

        return $this->releaseOrder($order, false);
    }

    public function releaseOrder(CommissionOrder $order, bool $automatic): CommissionOrder
    {
        return DB::transaction(function () use ($order, $automatic) {
            $locked = CommissionOrder::query()->lockForUpdate()->with(['request', 'creator', 'paymentIntent'])->findOrFail($order->id);
            if ($locked->status === 'released') {
                return $locked;
            }
            if ($locked->status !== 'delivered' || ($automatic && ($locked->auto_release_at === null || $locked->auto_release_at->isFuture()))) {
                throw ValidationException::withMessages(['order' => 'This delivery cannot be accepted yet.']);
            }

            $this->creditCreator($locked, $locked->amount_cents - $locked->platform_fee_cents, 'commission_release');
            $locked->update(['status' => 'released', 'accepted_at' => now()]);
            $locked->request->update(['status' => 'completed']);
            $locked->client->notify(new CommissionNotification($automatic ? 'auto_released' : 'accepted', $locked->request, $locked->client, $locked));
            if ($automatic) {
                $locked->creator->notify(new CommissionNotification('auto_released', $locked->request, $locked->client, $locked));
            } else {
                $locked->creator->notify(new CommissionNotification('accepted', $locked->request, $locked->client, $locked));
            }

            return $locked->refresh();
        });
    }

    public function autoReleaseDueOrders(): int
    {
        $count = 0;
        CommissionOrder::where('status', 'delivered')->where('auto_release_at', '<=', now())
            ->orderBy('id')->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    try {
                        $released = $this->releaseOrder($order, true);
                        if ($released->status === 'released') {
                            $count++;
                        }
                    } catch (ValidationException) {
                        // A concurrent dispute or acceptance already changed this order.
                    }
                }
            });

        return $count;
    }

    public function openDispute(User $user, CommissionOrder $order, string $reason): CommissionDispute
    {
        return DB::transaction(function () use ($user, $order, $reason) {
            $locked = CommissionOrder::query()->lockForUpdate()->with('request')->findOrFail($order->id);
            abort_unless(in_array($user->id, [$locked->client_id, $locked->creator_id], true), 404);
            if (! in_array($locked->status, ['escrowed', 'delivered'], true)) {
                throw ValidationException::withMessages(['order' => 'A dispute can only be opened on an active escrow order.']);
            }

            $dispute = $locked->disputes()->create([
                'uuid' => (string) Str::uuid(),
                'opened_by' => $user->id,
                'reason' => $reason,
                'status' => 'open',
            ]);
            $locked->update(['status' => 'disputed']);
            $locked->request->update(['status' => 'disputed']);
            $locked->client->notify(new CommissionNotification('disputed', $locked->request, $user, $locked));
            $locked->creator->notify(new CommissionNotification('disputed', $locked->request, $user, $locked));

            return $dispute;
        });
    }

    public function resolveDispute(User $admin, CommissionDispute $dispute, int $releaseAmount, string $resolution): CommissionDispute
    {
        $dispute = DB::transaction(function () use ($admin, $dispute, $releaseAmount, $resolution) {
            $locked = CommissionDispute::query()->lockForUpdate()->with('order')->findOrFail($dispute->id);
            if ($locked->status === 'resolved') {
                return $locked;
            }
            if ($locked->status === 'pending'
                && ($locked->release_amount_cents !== $releaseAmount || $locked->resolution !== $resolution)) {
                throw ValidationException::withMessages(['resolution' => 'A pending provider refund must settle before the resolution can change.']);
            }
            if ($locked->order->status !== 'disputed' || $releaseAmount < 0 || $releaseAmount > $locked->order->amount_cents) {
                throw ValidationException::withMessages(['release_amount_cents' => 'The dispute resolution amount is invalid.']);
            }

            $locked->update([
                'status' => 'pending',
                'release_amount_cents' => $releaseAmount,
                'resolution' => $resolution,
                'resolved_by' => $admin->id,
            ]);

            return $locked->refresh()->load('order');
        });

        $refundAmount = $dispute->order->amount_cents - $releaseAmount;
        if ($refundAmount > 0) {
            $refund = $this->payments->refund(
                $dispute->order->paymentIntent,
                $refundAmount,
                'Commission dispute '.$dispute->uuid,
                $dispute->uuid,
                [
                    'commission_dispute_id' => $dispute->id,
                    'release_amount_cents' => $releaseAmount,
                    'resolution' => $resolution,
                    'admin_id' => $admin->id,
                ],
            );
            if ($refund->status->value === 'succeeded') {
                $this->completeDisputeRefund($dispute->order->paymentIntent, $refund);
            }
        } else {
            $this->completeDisputeResolution($dispute, $dispute->order);
        }

        return $dispute->refresh();
    }

    public function completeDisputeRefund(PaymentIntent $intent, \App\Models\PaymentRefund $refund): void
    {
        $disputeId = (int) data_get($refund->metadata, 'commission_dispute_id');
        if ($disputeId === 0 || $refund->status->value !== 'succeeded') {
            return;
        }
        $dispute = CommissionDispute::with('order')->find($disputeId);
        if ($dispute === null || $dispute->order->payment_intent_id !== $intent->id) {
            return;
        }

        $this->completeDisputeResolution($dispute, $dispute->order);
    }

    public function createReview(User $client, CommissionOrder $order, int $rating, string $comment): CommissionReview
    {
        return DB::transaction(function () use ($client, $order, $rating, $comment) {
            $locked = CommissionOrder::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($locked->client_id === $client->id, 404);
            if ($locked->status !== 'released') {
                throw ValidationException::withMessages(['order' => 'A review is available after the escrow is released.']);
            }
            if ($locked->review()->exists()) {
                throw ValidationException::withMessages(['review' => 'This order already has a review.']);
            }

            $review = $locked->review()->create(['rating' => $rating, 'comment' => $comment]);
            $locked->creator->notify(new CommissionNotification('reviewed', $locked->request, $client, $locked));

            return $review;
        });
    }

    public function dashboard(User $user): array
    {
        $requests = CommissionRequest::with(['user:id,username,first_name,last_name', 'offers.creator:id,username,first_name,last_name'])
            ->where('user_id', $user->id)->latest()->get();
        $orders = CommissionOrder::with($this->orderRelations())
            ->where(fn ($query) => $query->where('client_id', $user->id)->orWhere('creator_id', $user->id))
            ->latest()->get();
        $offers = CommissionOffer::with(['request.user:id,username,first_name,last_name'])
            ->where('creator_id', $user->id)->latest()->get();

        return compact('requests', 'orders', 'offers');
    }

    public function creatorReviews(User $creator): array
    {
        $reviews = CommissionReview::query()->with(['order.client:id,username,first_name,last_name'])
            ->whereHas('order', fn ($query) => $query->where('creator_id', $creator->id))
            ->latest()->limit(8)->get();
        $summary = CommissionReview::query()->join('commission_orders', 'commission_orders.id', '=', 'commission_reviews.order_id')
            ->where('commission_orders.creator_id', $creator->id)
            ->selectRaw('COUNT(*) as reviews_count, AVG(rating) as average_rating')->first();

        return [
            'average_rating' => round((float) $summary->average_rating, 1),
            'reviews_count' => (int) $summary->reviews_count,
            'reviews' => $reviews->map(fn (CommissionReview $review) => [
                'rating' => $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
                'client' => [
                    'username' => $review->order->client->username,
                    'name' => $review->order->client->name,
                ],
            ])->all(),
        ];
    }

    public function orderRelations(): array
    {
        return [
            'request.user:id,username,first_name,last_name',
            'offer.creator:id,username,first_name,last_name',
            'client:id,username,first_name,last_name',
            'creator:id,username,first_name,last_name',
            'deliveries', 'review', 'disputes.opener:id,username', 'paymentIntent',
        ];
    }

    private function assertWalletCurrency(User $user, string $currency): void
    {
        $walletCurrency = Wallet::where('user_id', $user->id)->orderBy('id')->value('currency');
        if ($walletCurrency !== $currency) {
            throw ValidationException::withMessages(['currency' => 'Currency must match the user wallet.']);
        }
    }

    private function assertWithinBudget(CommissionRequest $request, int $price): void
    {
        if (($request->budget_min !== null && $price < $request->budget_min)
            || ($request->budget_max !== null && $price > $request->budget_max)) {
            throw ValidationException::withMessages(['price_cents' => 'Offer price must be within the request budget.']);
        }
    }

    private function reopenAfterPaymentFailure(int $requestId, int $offerId): void
    {
        DB::transaction(function () use ($requestId, $offerId) {
            $request = CommissionRequest::query()->lockForUpdate()->find($requestId);
            $offer = CommissionOffer::query()->lockForUpdate()->find($offerId);
            $hasActiveCheckout = PaymentIntent::query()->where('metadata->request.purpose', 'commission_escrow')
                ->where('metadata->request.offer_id', $offerId)
                ->whereIn('status', [IntentStatus::Creating, IntentStatus::Pending, IntentStatus::Succeeded, IntentStatus::PartiallyRefunded])
                ->exists();
            if ($request?->status === 'matched' && $offer?->status === 'accepted' && ! $hasActiveCheckout
                && ! CommissionOrder::where('request_id', $requestId)->exists()) {
                $request->update(['status' => 'open']);
                $offer->update(['status' => 'pending']);
            }
        });
    }

    private function creditCreator(CommissionOrder $order, int $amount, string $source): void
    {
        if ($amount <= 0) {
            return;
        }

        $wallet = Wallet::where('user_id', $order->creator_id)->orderBy('id')->lockForUpdate()->first();
        if ($wallet === null || $wallet->currency !== $order->paymentIntent->currency) {
            throw new PaymentOperationException('Creator wallet is unavailable or uses a different currency.');
        }
        if ($wallet->transactions()->where('transaction_type', TransactionType::PAYMENT)
            ->where('metadata->reference_id', $order->uuid)->where('metadata->source', $source)->exists()) {
            return;
        }

        $currentBalance = MinorAmount::parse((string) $wallet->getRawOriginal('balance'));
        if ($currentBalance + $amount > MinorAmount::WALLET_MAX) {
            throw new PaymentOperationException('Creator wallet balance is outside the supported range.');
        }
        $wallet->update(['balance' => MinorAmount::decimal($currentBalance + $amount)]);
        $wallet->transactions()->create([
            'amount' => MinorAmount::decimal($amount),
            'transaction_type' => TransactionType::PAYMENT,
            'status' => TransactionStatus::COMPLETED,
            'direction' => TransactionDirection::INCOMING,
            'commission' => $order->amount_cents > 0 ? ($order->platform_fee_cents / $order->amount_cents) * 100 : 0,
            'currency' => $wallet->currency,
            'metadata' => [
                'reference_id' => $order->uuid,
                'source' => $source,
                'order_uuid' => $order->uuid,
            ],
        ]);
    }

    private function completeDisputeResolution(CommissionDispute $dispute, CommissionOrder $order): void
    {
        DB::transaction(function () use ($dispute, $order) {
            $lockedDispute = CommissionDispute::query()->lockForUpdate()->findOrFail($dispute->id);
            $lockedOrder = CommissionOrder::query()->lockForUpdate()->with(['request', 'paymentIntent'])->findOrFail($order->id);
            if ($lockedDispute->status === 'resolved') {
                return;
            }
            if ($lockedDispute->status !== 'pending') {
                return;
            }
            $refundAmount = $lockedOrder->amount_cents - (int) $lockedDispute->release_amount_cents;
            if ($refundAmount > 0) {
                $refund = $lockedOrder->paymentIntent->refunds()->where('operation_id', $lockedDispute->uuid)
                    ->where('status', 'succeeded')->first();
                if ($refund === null || $refund->amount !== $refundAmount || $refund->currency !== $lockedOrder->paymentIntent->currency) {
                    return;
                }
            }

            $grossRelease = (int) $lockedDispute->release_amount_cents;
            $feeRate = max(0, min(1, (float) config('creator.commission_fee', 0.15)));
            $fee = min($grossRelease, (int) round($grossRelease * $feeRate, 0, PHP_ROUND_HALF_UP));
            $lockedOrder->platform_fee_cents = $fee;
            $this->creditCreator($lockedOrder, $grossRelease - $fee, 'commission_dispute');
            $lockedOrder->update([
                'status' => $grossRelease > 0 ? 'released' : 'refunded',
                'accepted_at' => $grossRelease > 0 ? now() : null,
                'platform_fee_cents' => $fee,
            ]);
            $lockedOrder->request->update(['status' => $grossRelease > 0 ? 'completed' : 'cancelled']);
            $lockedDispute->update([
                'status' => 'resolved',
                'resolved_at' => now(),
            ]);

            $admin = User::find($lockedDispute->resolved_by) ?? $lockedOrder->client;
            $lockedOrder->client->notify(new CommissionNotification('dispute_resolved', $lockedOrder->request, $admin, $lockedOrder));
            $lockedOrder->creator->notify(new CommissionNotification('dispute_resolved', $lockedOrder->request, $admin, $lockedOrder));
            \App\Services\Admin\AdminAudit::record('commissions', 'dispute_resolved', 'commission_order', $lockedOrder->id, [
                'dispute_uuid' => $lockedDispute->uuid,
                'release_gross_cents' => $grossRelease,
                'platform_fee_cents' => $fee,
                'creator_payout_cents' => $grossRelease - $fee,
                'refund_cents' => $refundAmount,
                'resolution' => $lockedDispute->resolution,
            ]);
        });
    }
}
