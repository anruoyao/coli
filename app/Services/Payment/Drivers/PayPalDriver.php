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
use App\Services\Payment\MinorAmount;
use Illuminate\Http\Client\PendingRequest;
use InvalidArgumentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

class PayPalDriver implements PaymentGateway, PaymentGatewayInterface
{
    public function createIntent(PaymentIntentData $data): PaymentIntentResult
    {
        $this->requireConfiguration();
        $order = $this->createOrder(MinorAmount::decimal($data->amount), $data->currency, $data->description,
            route('callback.paypal.success'), route('callback.paypal.cancel'), $data->uuid, legacy: false);

        return $this->intentResult($order);
    }

    public function retrieve(string $reference): PaymentIntentResult
    {
        $this->requireConfiguration();

        return $this->intentResult($this->order($reference));
    }

    public function refund(string $reference, ?int $amount = null, string $reason = ''): RefundResult
    {
        $this->requireConfiguration();
        $order = $this->order($reference);
        $capture = data_get($order, 'purchase_units.0.payments.captures.0');
        if (! isset($capture['id'], $capture['amount']['currency_code'])) {
            throw new \RuntimeException('PayPal order has no capture to refund.');
        }

        $params = array_filter(['note_to_payer' => $reason]);
        if ($amount !== null) {
            $params['amount'] = ['value' => MinorAmount::decimal($amount), 'currency_code' => $capture['amount']['currency_code']];
        }

        $refund = $this->api()->post('/v2/payments/captures/'.rawurlencode($capture['id']).'/refund', $params ?: (object) [])->throw()->json();

        return $this->refundResult($refund);
    }

    public function verifyWebhook(Request $request): WebhookEvent
    {
        $this->requireConfiguration();
        $payload = $request->json()->all();
        if (! is_string($payload['id'] ?? null) || ! is_string($payload['event_type'] ?? null)) {
            throw new InvalidWebhookException('Invalid PayPal event.');
        }

        $verification = ['webhook_id' => $this->setting('webhook_id'), 'webhook_event' => $payload];
        foreach (['auth_algo', 'cert_url', 'transmission_id', 'transmission_sig', 'transmission_time'] as $key) {
            $verification[$key] = $request->header('PAYPAL-'.str_replace('_', '-', $key));
            if (blank($verification[$key])) {
                throw new InvalidWebhookException('Missing PayPal signature headers.');
            }
        }
        if ($this->api()->post('/v1/notifications/verify-webhook-signature', $verification)->throw()->json('verification_status') !== 'SUCCESS') {
            throw new InvalidWebhookException('Invalid PayPal signature.');
        }

        $reference = data_get($payload, 'resource.supplementary_data.related_ids.order_id');
        $status = match ($payload['event_type']) {
            'PAYMENT.CAPTURE.COMPLETED' => IntentStatus::Succeeded,
            // A denied funding source can be retried on the same checkout order.
            default => null,
        };

        if ($status !== null && ! is_string($reference)) {
            throw new InvalidWebhookException('Missing PayPal order reference.');
        }

        $amount = data_get($payload, 'resource.amount');
        $refund = null;
        try {
            if (in_array($payload['event_type'], ['PAYMENT.REFUND.PENDING', 'PAYMENT.REFUND.FAILED', 'PAYMENT.CAPTURE.REFUNDED'], true)
                && isset($payload['resource']['id'], $amount['value'], $amount['currency_code'])) {
                $refund = $this->refundResult($payload['resource']);
            }
            $minor = $status !== null && is_string($amount['value'] ?? null) ? MinorAmount::parse($amount['value']) : null;
        } catch (InvalidArgumentException $e) {
            throw new InvalidWebhookException('Invalid PayPal amount.', previous: $e);
        }

        return new WebhookEvent($payload['id'], $payload['event_type'], $payload, $reference, $status,
            $minor, $status !== null ? ($amount['currency_code'] ?? null) : null, $refund);
    }

    public function capabilities(): GatewayCapabilities
    {
        $configured = config('payments.gateways.paypal.enabled') && filled($this->setting('client_id'))
            && filled($this->setting('secret_key')) && filled($this->setting('webhook_id'))
            && in_array($this->setting('mode'), ['sandbox', 'live'], true);

        return new GatewayCapabilities(config('payments.gateways.paypal.currencies'), true, true, $configured);
    }

    public function fetchAccessToken(): string
    {
        return $this->accessToken(legacy: true);
    }

    public function createPaymentIntent(PaymentIntent $paymentIntent): PaymentIntentResult
    {
        try {
            $order = $this->createOrder($paymentIntent->amount, $paymentIntent->currency, $paymentIntent->description,
                $paymentIntent->returnUrl, $paymentIntent->cancelUrl, null, legacy: true);

            return $this->intentResult($order);
        } catch (Throwable $e) {
            return new PaymentIntentResult(null, false, message: $e->getMessage());
        }
    }

    public function capturePayment(string $orderId): bool
    {
        try {
            return $this->capture($orderId, legacy: true);
        } catch (Throwable $e) {
            payment_log($e->getMessage());

            return false;
        }
    }

    public function captureIntent(string $orderId): bool
    {
        $this->requireConfiguration();

        return $this->capture($orderId, legacy: false);
    }

    private function capture(string $orderId, bool $legacy): bool
    {
        return $this->api($legacy)->withHeaders(['PayPal-Request-Id' => 'capture-'.$orderId])
            ->withBody('{}', 'application/json')->post('/v2/checkout/orders/'.rawurlencode($orderId).'/capture')
            ->throw()->json('status') === 'COMPLETED';
    }

    private function createOrder(string $amount, string $currency, string $description, string $returnUrl, string $cancelUrl, ?string $uuid, bool $legacy): array
    {
        $api = $this->api($legacy)->withHeaders(['Prefer' => 'return=representation']);
        if ($uuid !== null) {
            $api->withHeaders(['PayPal-Request-Id' => $uuid]);
        }

        return $api->post('/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [array_filter([
                'amount' => ['value' => $amount, 'currency_code' => $currency],
                'description' => $description,
                'custom_id' => $legacy ? (string) time() : $uuid,
            ])],
            'application_context' => ['return_url' => $returnUrl, 'cancel_url' => $cancelUrl],
        ])->throw()->json();
    }

    private function order(string $reference): array
    {
        return $this->api()->get('/v2/checkout/orders/'.rawurlencode($reference))->throw()->json();
    }

    private function intentResult(array $order): PaymentIntentResult
    {
        $capture = data_get($order, 'purchase_units.0.payments.captures.0');
        $status = match ($capture['status'] ?? null) {
            'COMPLETED' => IntentStatus::Succeeded,
            'PARTIALLY_REFUNDED' => IntentStatus::PartiallyRefunded,
            'REFUNDED' => IntentStatus::Refunded,
            default => IntentStatus::Pending,
        };
        $amount = $capture['amount'] ?? data_get($order, 'purchase_units.0.amount');
        $approval = collect($order['links'] ?? [])->first(fn (array $link) => in_array($link['rel'], ['approve', 'payer-action'], true));

        return new PaymentIntentResult($order['id'], true, url: $approval['href'] ?? '', status: $status,
            amount: isset($amount['value']) ? MinorAmount::parse($amount['value']) : null,
            currency: $amount['currency_code'] ?? null);
    }

    private function refundResult(array $refund): RefundResult
    {
        return new RefundResult($refund['id'], MinorAmount::parse($refund['amount']['value']), $refund['amount']['currency_code'],
            match ($refund['status'] ?? null) {
                'COMPLETED' => RefundStatus::Succeeded,
                'FAILED', 'CANCELLED' => RefundStatus::Failed,
                default => RefundStatus::Pending,
            });
    }

    private function api(bool $legacy = false): PendingRequest
    {
        return Http::baseUrl($this->baseUrl($legacy))->connectTimeout(3)->timeout(10)->withToken($this->accessToken($legacy));
    }

    private function accessToken(bool $legacy): string
    {
        return Http::withBasicAuth($this->setting('client_id', $legacy), $this->setting('secret_key', $legacy))
            ->connectTimeout(3)->timeout(10)->asForm()->post($this->baseUrl($legacy).'/v1/oauth2/token', [
                'grant_type' => 'client_credentials',
            ])->throw()->json('access_token');
    }

    private function baseUrl(bool $legacy): string
    {
        return $this->setting('mode', $legacy) === 'sandbox' ? 'https://api.sandbox.paypal.com' : 'https://api.paypal.com';
    }

    private function setting(string $key, bool $legacy = false): ?string
    {
        $fallback = match ($key) {
            'client_id', 'secret_key' => config('payment.providers.paypal.credentials.'.$key),
            'mode' => config('payment.providers.paypal.mode'),
            default => null,
        };

        return $legacy ? $fallback : (config('payments.gateways.paypal.'.$key) ?: $fallback);
    }

    private function requireConfiguration(): void
    {
        if (! $this->capabilities()->configured) {
            throw new GatewayNotConfiguredException('PayPal is not configured.');
        }
    }
}
