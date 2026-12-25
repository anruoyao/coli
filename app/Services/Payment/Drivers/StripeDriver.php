<?php

namespace App\Services\Payment\Drivers;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\Payment\IntentStatus;
use App\Enums\Payment\RefundStatus;
use App\Services\Payment\DTO\GatewayCapabilities;
use App\Services\Payment\DTO\PaymentIntent;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\DTO\PaymentIntentResult;
use App\Services\Payment\DTO\RefundResult;
use App\Services\Payment\DTO\WebhookEvent;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\InvalidWebhookException;
use App\Services\Payment\Interfaces\PaymentGatewayInterface;
use Illuminate\Http\Request;
use Stripe\PaymentIntent as StripeIntent;
use Stripe\Checkout\Session as StripeCheckoutSession;
use Stripe\Refund;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeDriver implements PaymentGateway, PaymentGatewayInterface
{
    public function createIntent(PaymentIntentData $data): PaymentIntentResult
    {
        $session = $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'adaptive_pricing' => ['enabled' => false],
            'line_items' => [[
                'price_data' => [
                    'currency' => strtolower($data->currency),
                    'product_data' => ['name' => $data->description ?: 'Payment'],
                    'unit_amount' => $data->amount,
                ],
                'quantity' => 1,
            ]],
            'client_reference_id' => $data->uuid,
            'metadata' => ['intent_uuid' => $data->uuid ?? ''],
            'payment_intent_data' => ['metadata' => ['intent_uuid' => $data->uuid ?? '']],
            'success_url' => $this->returnUrl($data->uuid),
            'cancel_url' => $this->cancelUrl($data->uuid),
            'expires_at' => now()->addMinutes(max(31, min(1439, (int) config('payments.expire_minutes'))))->timestamp,
        ], $data->uuid ? ['idempotency_key' => 'payment-intent-'.$data->uuid] : []);

        return new PaymentIntentResult($session->id, filled($session->url), url: (string) $session->url,
            amount: (int) $session->amount_total, currency: strtoupper($session->currency), expiresAt: (int) $session->expires_at);
    }

    public function retrieve(string $reference): PaymentIntentResult
    {
        if (str_starts_with($reference, 'cs_')) {
            $session = $this->client()->checkout->sessions->retrieve($reference);
            $status = match (true) {
                $session->status === 'expired' => IntentStatus::Expired,
                $session->payment_status === 'paid' => IntentStatus::Succeeded,
                default => IntentStatus::Pending,
            };

            return new PaymentIntentResult($session->id, true, url: (string) ($session->url ?? ''), status: $status,
                amount: isset($session->amount_total) ? (int) $session->amount_total : null,
                currency: isset($session->currency) ? strtoupper($session->currency) : null);
        }

        return $this->intentResult($this->client()->paymentIntents->retrieve($reference, ['expand' => ['latest_charge']]));
    }

    public function expireCheckoutSession(string $reference): void
    {
        $session = $this->client()->checkout->sessions->retrieve($reference);
        if ($session->status === 'expired') {
            return;
        }
        if ($session->status !== 'open') {
            throw new \RuntimeException('Stripe Checkout Session is no longer open.');
        }

        $this->client()->checkout->sessions->expire($reference);
    }

    public function refund(string $reference, ?int $amount = null, string $reason = ''): RefundResult
    {
        $metadata = ['reason' => $reason];
        if (str_starts_with($reference, 'cs_')) {
            $session = $this->client()->checkout->sessions->retrieve($reference, ['expand' => ['payment_intent']]);
            if (blank($session->payment_intent)) {
                throw new \RuntimeException('Stripe Checkout Session has no payment intent to refund.');
            }
            $reference = is_string($session->payment_intent) ? $session->payment_intent : $session->payment_intent->id;
            $intentUuid = $session->metadata->intent_uuid ?? null;
            if (filled($intentUuid)) {
                $metadata['intent_uuid'] = $intentUuid;
            }
        }
        $params = ['payment_intent' => $reference, 'metadata' => $metadata];
        if ($amount !== null) {
            $params['amount'] = $amount;
        }

        return $this->refundResult($this->client()->refunds->create($params));
    }

    public function verifyWebhook(Request $request): WebhookEvent
    {
        $this->requireConfiguration();
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $this->webhookSecret());
        } catch (\UnexpectedValueException|\Stripe\Exception\SignatureVerificationException $e) {
            throw new InvalidWebhookException('Invalid Stripe webhook.', previous: $e);
        }

        $object = $event->data->object;
        if ($object instanceof StripeCheckoutSession) {
            $status = match ($event->type) {
                'checkout.session.completed', 'checkout.session.async_payment_succeeded' =>
                    ($object->payment_status === 'paid' ? IntentStatus::Succeeded : null),
                'checkout.session.async_payment_failed' => IntentStatus::Failed,
                'checkout.session.expired' => IntentStatus::Expired,
                default => null,
            };

            return new WebhookEvent($event->id, $event->type, $event->toArray(), $object->id, $status,
                isset($object->amount_total) ? (int) $object->amount_total : null,
                isset($object->currency) ? strtoupper($object->currency) : null,
                intentUuid: $object->metadata->intent_uuid ?? $object->client_reference_id);
        }
        if ($object instanceof StripeIntent) {
            $status = match ($event->type) {
                'payment_intent.succeeded' => IntentStatus::Succeeded,
                'payment_intent.payment_failed' => IntentStatus::Failed,
                'payment_intent.canceled' => IntentStatus::Canceled,
                default => null,
            };

            return new WebhookEvent($event->id, $event->type, $event->toArray(), $object->id, $status,
                $status === IntentStatus::Succeeded ? $object->amount_received : $object->amount,
                strtoupper($object->currency), intentUuid: $object->metadata->intent_uuid ?? null);
        }

        if ($object instanceof Refund && in_array($event->type, ['refund.created', 'refund.updated', 'refund.failed'], true)) {
            return new WebhookEvent($event->id, $event->type, $event->toArray(), $object->payment_intent,
                refund: $this->refundResult($object), intentUuid: $object->metadata->intent_uuid ?? null);
        }

        return new WebhookEvent($event->id, $event->type, $event->toArray());
    }

    public function capabilities(): GatewayCapabilities
    {
        $configured = config('payments.gateways.stripe.enabled') && filled($this->secretKey()) && filled($this->webhookSecret());

        return new GatewayCapabilities(config('payments.gateways.stripe.currencies'), true, true, $configured);
    }

    public function createPaymentIntent(PaymentIntent $paymentIntent): PaymentIntentResult
    {
        try {
            $session = (new StripeClient(config('payment.providers.stripe.credentials.secret_key')))->checkout->sessions->create([
                'payment_method_types' => ['card'],
                'adaptive_pricing' => ['enabled' => false],
                'line_items' => [[
                    'price_data' => [
                        'currency' => strtolower($paymentIntent->currency),
                        'product_data' => ['name' => $paymentIntent->title, 'description' => $paymentIntent->description],
                        'unit_amount' => (int) round((float) $paymentIntent->amount * 100),
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => $paymentIntent->returnUrl,
                'cancel_url' => $paymentIntent->cancelUrl,
            ]);

            return new PaymentIntentResult($session->id, true, url: $session->url);
        } catch (\Exception $e) {
            return new PaymentIntentResult(null, false, message: $e->getMessage());
        }
    }

    private function intentResult(StripeIntent $intent): PaymentIntentResult
    {
        $status = match ($intent->status) {
            'succeeded' => IntentStatus::Succeeded,
            'canceled' => IntentStatus::Canceled,
            default => IntentStatus::Pending,
        };

        if ($status === IntentStatus::Succeeded && ($intent->latest_charge->amount_refunded ?? 0) > 0) {
            $status = $intent->latest_charge->refunded ? IntentStatus::Refunded : IntentStatus::PartiallyRefunded;
        }

        return new PaymentIntentResult($intent->id, true, status: $status,
            amount: $status->isPaid() ? $intent->amount_received : $intent->amount,
            currency: strtoupper($intent->currency), clientSecret: $intent->client_secret);
    }

    private function refundResult(Refund $refund): RefundResult
    {
        return new RefundResult($refund->id, $refund->amount, strtoupper($refund->currency), match ($refund->status) {
            'succeeded' => RefundStatus::Succeeded,
            'failed', 'canceled' => RefundStatus::Failed,
            default => RefundStatus::Pending,
        });
    }

    private function client(): StripeClient
    {
        $this->requireConfiguration();

        return new StripeClient($this->secretKey());
    }

    private function secretKey(): ?string
    {
        return config('payments.gateways.stripe.secret_key') ?: config('payment.providers.stripe.credentials.secret_key');
    }

    private function webhookSecret(): ?string
    {
        return config('payments.gateways.stripe.webhook_secret') ?: config('payment.providers.stripe.webhook.secret');
    }

    private function requireConfiguration(): void
    {
        if (! $this->capabilities()->configured) {
            throw new GatewayNotConfiguredException('Stripe is not configured.');
        }
    }

    private function returnUrl(?string $uuid): string
    {
        return rtrim((string) (config('app.url') ?: config('app.app_url')), '/').'/support/checkout?intent='.urlencode((string) $uuid);
    }

    private function cancelUrl(?string $uuid): string
    {
        return $this->returnUrl($uuid).'&cancel=1';
    }
}
