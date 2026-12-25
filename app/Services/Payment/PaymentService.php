<?php

namespace App\Services\Payment;

use App\Enums\Payment\IntentStatus;
use App\Enums\Payment\RefundStatus;
use App\Enums\Wallet\TransactionDirection;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionType;
use App\Models\PaymentIntent;
use App\Models\PaymentRefund;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\DTO\RefundResult;
use App\Services\Payment\DTO\WebhookEvent;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\GatewayUnavailableException;
use App\Services\Payment\Exceptions\PaymentOperationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    public function __construct(private GatewayManager $gateways) {}

    public function createIntent(User $user, PaymentIntentData $data, ?string $gateway = null): PaymentIntent
    {
        $name = $gateway ?? $this->gateways->defaultName();
        $driver = $this->gateways->driver($name);
        $capabilities = $driver->capabilities();
        if (! $capabilities->configured) {
            throw new GatewayNotConfiguredException("Payment gateway {$name} is not configured.");
        }

        if ($data->currency !== 'CNY' || ! in_array($data->currency, $capabilities->currencies, true)
            || $user->wallet()->orderBy('id')->value('currency') !== $data->currency) {
            throw new PaymentOperationException('仅支持人民币支付，且支付渠道和钱包都必须支持人民币。');
        }
        $minimum = $this->gateways->minimumForNewPayment($name);
        if ($data->amount < $minimum) {
            throw new PaymentOperationException('当前支付渠道的最低金额为 ¥'.MinorAmount::decimal($minimum).'。');
        }
        if ($data->amount > MinorAmount::WALLET_MAX) {
            throw new PaymentOperationException('Payment amount is outside the supported range.');
        }

        $intent = PaymentIntent::create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'gateway' => $name,
            'amount' => $data->amount,
            'currency' => $data->currency,
            'description' => $data->description,
            'metadata' => ['request' => $data->metadata],
            'status' => IntentStatus::Creating,
            'expires_at' => now()->addMinutes(config('payments.expire_minutes')),
        ]);

        try {
            $result = $driver->createIntent(new PaymentIntentData($data->amount, $data->currency, $data->description, $data->metadata, $intent->uuid));
        } catch (Throwable $e) {
            throw new GatewayUnavailableException('The gateway could not confirm intent creation.', previous: $e);
        }
        if (! $result->success || blank($result->referenceId)) {
            $intent->update(['status' => IntentStatus::Failed]);
            throw new GatewayUnavailableException('The gateway rejected intent creation.');
        }
        if ($result->amount !== $intent->amount || $result->currency !== $intent->currency) {
            $intent->update(['reference' => $result->referenceId, 'status' => IntentStatus::Failed]);
            throw new GatewayUnavailableException('The gateway returned a different amount or currency.');
        }

        $intent->update([
            'reference' => $result->referenceId,
            'client_secret' => $result->clientSecret,
            'metadata' => [...$intent->metadata, 'checkout_url' => $result->url ?: null],
            'status' => $result->status === IntentStatus::Failed ? IntentStatus::Failed : IntentStatus::Pending,
            'expires_at' => $result->expiresAt === null ? $intent->expires_at : \Illuminate\Support\Carbon::createFromTimestamp($result->expiresAt),
        ]);

        return $intent;
    }

    public function confirmByWebhook(string $gateway, WebhookEvent $event): PaymentWebhookEvent
    {
        $record = DB::transaction(function () use ($gateway, $event) {
            $delivery = PaymentWebhookEvent::where('gateway', $gateway)->where('event_id', $event->id);
            $existing = (clone $delivery)->first();
            if ($existing?->processed_at !== null) {
                return $existing;
            }

            $now = now();
            DB::table('payment_webhook_events')->upsert([[
                'gateway' => $gateway,
                'event_id' => $event->id,
                'type' => $event->type,
                'payload' => json_encode($event->payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
                'status' => 'received',
                'created_at' => $now,
                'updated_at' => $now,
            ]], ['gateway', 'event_id'], ['gateway' => DB::raw('payment_webhook_events.gateway')]);
            $record = $delivery->lockForUpdate()->firstOrFail();
            if ($record->processed_at !== null) {
                return $record;
            }

            $intent = $this->intentForEvent($gateway, $event);
            $record->payment_intent_id = $intent?->id;
            try {
                $record->status = DB::transaction(fn () => $this->applyEvent($intent, $event));
                $record->error = null;
            } catch (PaymentOperationException $e) {
                $record->status = 'rejected';
                $record->error = $e->getMessage();
            } catch (GatewayUnavailableException $e) {
                $record->error = $e->getMessage();
                $record->save();

                return $record;
            }
            $record->processed_at = $now;
            $record->save();

            return $record;
        });
        if ($record->processed_at === null) {
            throw new GatewayUnavailableException($record->error);
        }

        return $record;
    }

    private function intentForEvent(string $gateway, WebhookEvent $event): ?PaymentIntent
    {
        if ($event->intentUuid !== null) {
            $boundIntent = PaymentIntent::where('gateway', $gateway)->where('uuid', $event->intentUuid)->lockForUpdate()->first();
            if ($boundIntent !== null) {
                return $boundIntent;
            }
        }
        $reference = $event->reference;
        if ($reference === null && $event->refund !== null) {
            return PaymentIntent::where('gateway', $gateway)
                ->whereHas('refunds', fn ($query) => $query->where('gateway_refund_id', $event->refund->reference))
                ->lockForUpdate()->first();
        }

        if ($reference === null) {
            return null;
        }

        $intent = PaymentIntent::where('gateway', $gateway)->where('reference', $reference)->lockForUpdate()->first();

        return $intent?->reference === $reference ? $intent : null;
    }

    private function applyEvent(?PaymentIntent $intent, WebhookEvent $event): string
    {
        if ($event->status === null && $event->refund === null) {
            return 'ignored';
        }
        if ($intent === null) {
            if ($event->status !== null) {
                throw new GatewayUnavailableException('No intent is available for this payment reference.');
            }

            return 'ignored';
        }
        if ($event->refund !== null) {
            $refund = $intent->refunds()->where('gateway_refund_id', $event->refund->reference)->lockForUpdate()->first();
            if ($refund === null && $intent->refunds()->whereNull('gateway_refund_id')->where('status', RefundStatus::Pending)->exists()) {
                throw new GatewayUnavailableException('The gateway refund reference is not available yet.');
            }
            if ($refund === null) {
                throw new PaymentOperationException('Refund was not initiated locally.');
            }
            $this->settleRefund($intent, $refund, $event->refund);

            return 'processed';
        }
        if ($intent->reference === null && $intent->status === IntentStatus::Creating) {
            throw new GatewayUnavailableException('The local payment reference is not available yet.');
        }
        // Hosted Stripe checkout may perform multiple card attempts. Only its session events finalize it.
        if ($this->isStripeCheckout($intent) && str_starts_with((string) $event->reference, 'pi_')) {
            return 'ignored';
        }
        if ($event->reference !== $intent->reference) {
            throw new PaymentOperationException('Webhook reference does not match the payment intent.');
        }
        if ($event->amount !== $intent->amount || $event->currency !== $intent->currency) {
            throw new PaymentOperationException('Webhook amount or currency does not match the payment intent.');
        }
        if (($event->intentUuid !== null || $this->isStripeCheckout($intent))
            && ! hash_equals($intent->uuid, (string) $event->intentUuid)) {
            throw new PaymentOperationException('Webhook intent binding does not match the payment intent.');
        }
        if ($intent->status->isPaid() || $event->status === IntentStatus::Pending) {
            return 'ignored';
        }
        if ($intent->status !== IntentStatus::Pending) {
            if ($event->status === IntentStatus::Succeeded) {
                throw new PaymentOperationException('Payment succeeded after the intent was closed.');
            }

            return 'ignored';
        }
        if (! in_array($event->status, [IntentStatus::Succeeded, IntentStatus::Failed, IntentStatus::Canceled, IntentStatus::Expired], true)) {
            return 'ignored';
        }

        if ($event->status === IntentStatus::Succeeded) {
            $intent->update(['status' => $event->status, 'paid_at' => now()]);
            if (in_array(data_get($intent->metadata, 'request.purpose'), ['membership', 'gift'], true)) {
                app(\App\Services\CreatorEconomy\CreatorEconomyService::class)->settlePaidIntent($intent);
            } elseif (data_get($intent->metadata, 'request.purpose') === 'commission_escrow') {
                app(\App\Services\Commissions\CommissionService::class)->settlePaidIntent($intent);
            } else {
                $this->creditWallet($intent);
            }
        } else {
            $intent->update(['status' => $event->status]);
            $this->closeUnpaidCheckout($intent);
        }

        return 'processed';
    }

    public function creditWallet(PaymentIntent $intent): void
    {
        DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            if (! $locked->status->isPaid()) {
                throw new PaymentOperationException('Only a paid intent can credit the wallet.');
            }

            $wallet = $this->lockWallet($locked);
            if ($wallet->transactions()->where('transaction_type', TransactionType::DEPOSIT)
                ->where('metadata->reference_id', $locked->uuid)->lockForUpdate()->first() !== null) {
                return;
            }
            $this->changeWallet($wallet, $locked, $locked->amount, TransactionType::DEPOSIT, TransactionDirection::INCOMING);
        });
    }

    public function refund(PaymentIntent $intent, ?int $amount = null, string $reason = '', ?string $operationId = null, array $metadata = []): PaymentRefund
    {
        $driver = $this->gateways->driver($intent->gateway);
        if (! $driver->capabilities()->configured) {
            throw new GatewayNotConfiguredException('Payment gateway is not configured.');
        }
        if (! $driver->capabilities()->refunds) {
            throw new PaymentOperationException('This gateway does not support refunds.');
        }

        $operationId ??= (string) Str::uuid();
        [$refund, $send] = DB::transaction(function () use ($intent, $amount, $reason, $operationId, $metadata) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            $existing = $locked->refunds()->where('operation_id', $operationId)->lockForUpdate()->first();
            if ($existing !== null) {
                if ($existing->status === RefundStatus::Failed
                    && data_get($locked->metadata, 'request.purpose') === 'commission_escrow') {
                    $existing->update(['status' => RefundStatus::Pending, 'gateway_refund_id' => null]);

                    return [$existing, true];
                }

                return [$existing, false];
            }
            if (! in_array($locked->status, [IntentStatus::Succeeded, IntentStatus::PartiallyRefunded], true)) {
                throw new PaymentOperationException('Only paid intents with a remaining amount can be refunded.');
            }

            $remaining = $locked->amount - (int) $locked->refunds()->where('status', '!=', RefundStatus::Failed)->lockForUpdate()->pluck('amount')->sum();
            $refundAmount = $amount ?? $remaining;
            if ($refundAmount <= 0 || $refundAmount > $remaining) {
                throw new PaymentOperationException('Refund exceeds the remaining payment amount.');
            }
            if (! $this->creditsWallet($locked)
                && data_get($locked->metadata, 'request.purpose') !== 'commission_escrow'
                && ($refundAmount !== $remaining || $remaining !== $locked->amount)) {
                throw new PaymentOperationException('Creator economy payments can only be refunded in full.');
            }

            if ($this->creditsWallet($locked)) {
                $wallet = $this->lockWallet($locked);
                $this->changeWallet($wallet, $locked, $refundAmount, TransactionType::REFUND, TransactionDirection::OUTGOING, $operationId);
            }

            return [$locked->refunds()->create([
                'operation_id' => $operationId,
                'amount' => $refundAmount,
                'currency' => $locked->currency,
                'status' => RefundStatus::Pending,
                'reason' => $reason,
                'metadata' => $metadata,
            ]), true];
        });
        if (! $send) {
            return $refund;
        }

        try {
            $result = $driver->refund($intent->reference, $refund->amount, $reason);
            return DB::transaction(function () use ($intent, $refund, $result) {
                $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
                $current = PaymentRefund::lockForUpdate()->findOrFail($refund->id);
                $this->settleRefund($locked, $current, $result);

                return $current;
            });
        } catch (Throwable $e) {
            $refund->update(['metadata' => [...(array) $refund->metadata, 'needs_review' => true]]);
            report($e);

            return $refund;
        }
    }

    private function settleRefund(PaymentIntent $intent, PaymentRefund $refund, RefundResult $result): void
    {
        if ($refund->amount !== $result->amount || $refund->currency !== $result->currency || blank($result->reference)) {
            throw new PaymentOperationException('Gateway refund details do not match the requested refund.');
        }
        if ($refund->status !== RefundStatus::Pending) {
            return;
        }
        if ($result->status === RefundStatus::Failed && $this->creditsWallet($intent)) {
            $this->changeWallet($this->lockWallet($intent), $intent, $refund->amount,
                TransactionType::REFUND, TransactionDirection::INCOMING, $refund->operation_id);
        }

        $refund->update(['gateway_refund_id' => $result->reference, 'status' => $result->status]);
        if ($result->status === RefundStatus::Succeeded) {
            $refunded = (int) $intent->refunds()->where('status', RefundStatus::Succeeded)->lockForUpdate()->pluck('amount')->sum();
            $intent->update(['status' => $refunded === $intent->amount ? IntentStatus::Refunded : IntentStatus::PartiallyRefunded]);
            if ($intent->status === IntentStatus::Refunded) {
                $economy = app(\App\Services\CreatorEconomy\CreatorEconomyService::class);
                match (data_get($intent->metadata, 'request.purpose')) {
                    'gift' => $economy->reverseGiftEarnings($intent),
                    'membership' => $economy->reverseMembershipEarnings($intent),
                    default => null,
                };
            }
            if (data_get($intent->metadata, 'request.purpose') === 'commission_escrow') {
                app(\App\Services\Commissions\CommissionService::class)->completeDisputeRefund($intent, $refund);
            }
        }
    }

    public function cancel(PaymentIntent $intent): PaymentIntent
    {
        if ($intent->status === IntentStatus::Pending && $this->isStripeCheckout($intent)) {
            try {
                app(\App\Services\Payment\Drivers\StripeDriver::class)->expireCheckoutSession($intent->reference);
            } catch (Throwable $e) {
                throw new GatewayUnavailableException('Stripe could not safely expire the checkout session.', previous: $e);
            }
        }

        return DB::transaction(function () use ($intent) {
            $locked = PaymentIntent::lockForUpdate()->findOrFail($intent->id);
            if (in_array($locked->status, [IntentStatus::Canceled, IntentStatus::Expired], true)) {
                return $locked;
            }
            if ($locked->status !== IntentStatus::Pending) {
                throw new PaymentOperationException('Only pending intents can be canceled.');
            }
            $locked->update(['status' => IntentStatus::Canceled]);
            $this->closeUnpaidCheckout($locked);

            return $locked;
        });
    }

    private function isStripeCheckout(PaymentIntent $intent): bool
    {
        return $intent->gateway === 'stripe' && str_starts_with((string) $intent->reference, 'cs_');
    }

    private function closeUnpaidCheckout(PaymentIntent $intent): void
    {
        match (data_get($intent->metadata, 'request.purpose')) {
            'gift' => app(\App\Services\CreatorEconomy\CreatorEconomyService::class)->closeUnpaidGift($intent),
            'commission_escrow' => app(\App\Services\Commissions\CommissionService::class)->reopenUnpaidCheckout($intent),
            default => null,
        };
    }

    public function expireIntents(): int
    {
        $expiredCount = 0;
        PaymentIntent::where('status', IntentStatus::Pending)->where('expires_at', '<=', now())
            ->orderBy('id')->chunkById(100, function ($intents) use (&$expiredCount) {
                foreach ($intents as $intent) {
                    if ($this->isStripeCheckout($intent)) {
                        try {
                            app(\App\Services\Payment\Drivers\StripeDriver::class)->expireCheckoutSession($intent->reference);
                        } catch (Throwable $e) {
                            // Do not close a payable (or already paid) remote checkout locally.
                            report($e);

                            continue;
                        }
                    }
                    DB::transaction(function () use ($intent, &$expiredCount) {
                        $locked = PaymentIntent::query()->lockForUpdate()->find($intent->id);
                        if ($locked === null || $locked->status !== IntentStatus::Pending || $locked->expires_at->isFuture()) {
                            return;
                        }
                        $locked->update(['status' => IntentStatus::Expired]);
                        $this->closeUnpaidCheckout($locked);
                        $expiredCount++;
                    });
                }
            });

        return $expiredCount;
    }

    public function reconcile(int $days = 7): iterable
    {
        foreach (PaymentIntent::where('created_at', '>=', now()->subDays($days))->lazyById() as $intent) {
            try {
                if ($intent->reference === null) {
                    if ($intent->status === IntentStatus::Creating) {
                        yield [$intent->uuid, $intent->gateway, $intent->status->value, 'missing reference', 'Creation needs review'];
                    }
                    continue;
                }
                $remote = $this->gateways->driver($intent->gateway)->retrieve($intent->reference);
                $matches = $remote->success && $remote->referenceId === $intent->reference
                    && $remote->amount === $intent->amount && $remote->currency === $intent->currency;
                if (! $matches || $remote->status !== $intent->status) {
                    yield [$intent->uuid, $intent->gateway, $intent->status->value, $remote->status->value,
                        $matches ? 'Status differs' : 'Gateway amount, currency, or reference differs'];
                }
            } catch (Throwable) {
                yield [$intent->uuid, $intent->gateway, $intent->status->value, 'unavailable', 'Gateway lookup failed'];
            }
        }
    }

    private function creditsWallet(PaymentIntent $intent): bool
    {
        return ! in_array(data_get($intent->metadata, 'request.purpose'), ['membership', 'gift', 'commission_escrow'], true);
    }

    private function lockWallet(PaymentIntent $intent): Wallet
    {
        $wallet = $intent->user_id === null ? null : Wallet::where('user_id', $intent->user_id)->orderBy('id')->lockForUpdate()->first();
        if ($wallet === null || $wallet->currency !== $intent->currency) {
            throw new PaymentOperationException('Wallet is unavailable or its currency has changed.');
        }

        return $wallet;
    }

    private function changeWallet(Wallet $wallet, PaymentIntent $intent, int $amount, TransactionType $type,
        TransactionDirection $direction, ?string $operationId = null): void
    {
        $balance = MinorAmount::parse($wallet->getRawOriginal('balance'));
        $newBalance = $direction === TransactionDirection::INCOMING ? $balance + $amount : $balance - $amount;
        if ($newBalance < 0 || $newBalance > MinorAmount::WALLET_MAX) {
            throw new PaymentOperationException('Wallet balance is outside the supported range for this transaction.');
        }

        $wallet->update(['balance' => MinorAmount::decimal($newBalance)]);
        $wallet->transactions()->create([
            'amount' => MinorAmount::decimal($amount),
            'transaction_type' => $type,
            'status' => TransactionStatus::COMPLETED,
            'direction' => $direction,
            'currency' => $intent->currency,
            'metadata' => array_filter([
                'reference_id' => $intent->uuid,
                'refund_operation_id' => $operationId,
                'source' => ['name' => $intent->gateway],
            ]),
        ]);
    }
}
