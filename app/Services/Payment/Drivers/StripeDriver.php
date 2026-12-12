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
use Stripe\Refund;
use Stripe\StripeClient;
use Stripe\Webhook;

class StripeDriver implements PaymentGateway, PaymentGatewayInterface
{
    public function createIntent(PaymentIntentData $data): PaymentIntentResult
    {
        $intent = $this->client()->paymentIntents->create([
            'amount' => $data->amount,
            'currency' => strtolower($data->currency),
            'description' => $data->description,
            'automatic_payment_methods' => ['enabled' => true],
            'metadata' => ['intent_uuid' => $data->uuid ?? ''],
        ], $data->uuid ? ['idempotency_key' => $data->uuid] : []);

        return $this->intentResult($intent);
    }

    public function retrieve(string $reference): PaymentIntentResult
    {
        return $this->intentResult($this->client()->paymentIntents->retrieve($reference, ['expand' => ['latest_charge']]));
    }

    public function refund(string $reference, ?int $amount = null, string $reason = ''): RefundResult
    {
        $params = ['payment_intent' => $reference, 'metadata' => ['reason' => $reason]];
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
        if ($object instanceof StripeIntent) {
            $status = match ($event->type) {
                'payment_intent.succeeded' => IntentStatus::Succeeded,
                'payment_intent.canceled' => IntentStatus::Canceled,
                default => null,
            };

            return new WebhookEvent($event->id, $event->type, $event->toArray(), $object->id, $status,
                $status === IntentStatus::Succeeded ? $object->amount_received : $object->amount, strtoupper($object->currency));
        }

        if ($object instanceof Refund && in_array($event->type, ['refund.created', 'refund.updated', 'refund.failed'], true)) {
            return new WebhookEvent($event->id, $event->type, $event->toArray(), $object->payment_intent, refund: $this->refundResult($object));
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
                'payment_method_types' => config('payment.providers.stripe.payment_method_types'),
                'line_items' => [[
                    'price_data' => [
                        'currency' => $paymentIntent->currency,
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
}
