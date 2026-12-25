<?php

namespace App\Services\Payment\Drivers;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\Payment\IntentStatus;
use App\Enums\Payment\RefundStatus;
use App\Models\PaymentIntent;
use App\Services\Payment\DTO\GatewayCapabilities;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\DTO\PaymentIntentResult;
use App\Services\Payment\DTO\RefundResult;
use App\Services\Payment\DTO\WebhookEvent;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use App\Services\Payment\Exceptions\InvalidWebhookException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class SandboxGateway implements PaymentGateway
{
    public function createIntent(PaymentIntentData $data): PaymentIntentResult
    {
        $this->requireConfiguration();

        return new PaymentIntentResult(
            'sb_'.($data->uuid ?? Str::uuid()),
            true,
            status: $this->outcome() === IntentStatus::Failed ? IntentStatus::Failed : IntentStatus::Pending,
            amount: $data->amount,
            currency: $data->currency,
        );
    }

    public function retrieve(string $reference): PaymentIntentResult
    {
        $this->requireConfiguration();
        $intent = PaymentIntent::where('gateway', 'sandbox')->where('reference', $reference)->firstOrFail();

        $event = $intent->webhookEvents()->whereIn('type', ['payment.succeeded', 'payment.failed'])
            ->where('status', 'processed')->latest('id')->value('type');
        $status = match ($event) {
            'payment.succeeded' => IntentStatus::Succeeded,
            'payment.failed' => IntentStatus::Failed,
            default => $this->outcome(),
        };
        if ($status === IntentStatus::Succeeded) {
            $refunded = (int) $intent->refunds()->where('status', RefundStatus::Succeeded)->sum('amount');
            $status = match (true) {
                $refunded === $intent->amount => IntentStatus::Refunded,
                $refunded > 0 => IntentStatus::PartiallyRefunded,
                default => $status,
            };
        }

        return new PaymentIntentResult($reference, true, status: $status, amount: $intent->amount, currency: $intent->currency);
    }

    public function refund(string $reference, ?int $amount = null, string $reason = ''): RefundResult
    {
        $this->requireConfiguration();
        $intent = PaymentIntent::where('gateway', 'sandbox')->where('reference', $reference)->firstOrFail();

        return new RefundResult('sb_ref_'.Str::uuid(), $amount ?? $intent->amount, $intent->currency, RefundStatus::Succeeded);
    }

    public function verifyWebhook(Request $request): WebhookEvent
    {
        $this->requireConfiguration();
        $signature = hash_hmac('sha256', $request->getContent(), $this->secret());
        if (! hash_equals($signature, (string) $request->header('X-Sandbox-Signature'))) {
            throw new InvalidWebhookException('Invalid sandbox signature.');
        }

        $body = $request->json()->all();
        $status = match ($body['type'] ?? null) {
            'payment.succeeded' => IntentStatus::Succeeded,
            'payment.failed' => IntentStatus::Failed,
            'payment.pending' => IntentStatus::Pending,
            default => null,
        };

        if ($status === null
            || ! is_string($body['id'] ?? null) || $body['id'] === '' || strlen($body['id']) > 191
            || ! is_string($body['reference'] ?? null) || $body['reference'] === '' || strlen($body['reference']) > 191
            || ! is_int($body['amount'] ?? null) || $body['amount'] <= 0
            || ! is_string($body['currency'] ?? null) || ! preg_match('/^[A-Z]{3}$/D', $body['currency'])) {
            throw new InvalidWebhookException('Invalid sandbox event.');
        }

        return new WebhookEvent($body['id'], $body['type'], $body, $body['reference'], $status, $body['amount'], $body['currency']);
    }

    public function capabilities(): GatewayCapabilities
    {
        $enabled = app()->environment('local', 'testing') && config('payments.gateways.sandbox.enabled') !== false;

        return new GatewayCapabilities(config('payments.gateways.sandbox.currencies'), true, true, $enabled && $this->secret() !== '');
    }

    private function secret(): string
    {
        return config('payments.gateways.sandbox.webhook_secret') ?: (
            config('app.key') ? hash_hmac('sha256', 'payments.sandbox.webhook', config('app.key')) : ''
        );
    }

    private function requireConfiguration(): void
    {
        if (! $this->capabilities()->configured) {
            throw new GatewayNotConfiguredException('Sandbox is not configured.');
        }
    }

    private function outcome(): IntentStatus
    {
        return match (config('payments.gateways.sandbox.outcome')) {
            'succeeded' => IntentStatus::Succeeded,
            'failed' => IntentStatus::Failed,
            default => IntentStatus::Pending,
        };
    }
}
