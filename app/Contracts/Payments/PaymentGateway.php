<?php

namespace App\Contracts\Payments;

use App\Services\Payment\DTO\GatewayCapabilities;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\DTO\PaymentIntentResult;
use App\Services\Payment\DTO\RefundResult;
use App\Services\Payment\DTO\WebhookEvent;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function createIntent(PaymentIntentData $data): PaymentIntentResult;

    public function retrieve(string $reference): PaymentIntentResult;

    public function refund(string $reference, ?int $amount = null, string $reason = ''): RefundResult;

    public function verifyWebhook(Request $request): WebhookEvent;

    public function capabilities(): GatewayCapabilities;
}
