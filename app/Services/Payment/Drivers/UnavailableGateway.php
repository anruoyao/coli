<?php

namespace App\Services\Payment\Drivers;

use App\Contracts\Payments\PaymentGateway;
use App\Services\Payment\DTO\GatewayCapabilities;
use App\Services\Payment\DTO\PaymentIntentData;
use App\Services\Payment\Exceptions\GatewayNotConfiguredException;
use Illuminate\Http\Request;

abstract class UnavailableGateway implements PaymentGateway
{
    public function createIntent(PaymentIntentData $data): never
    {
        $this->unavailable();
    }

    public function retrieve(string $reference): never
    {
        $this->unavailable();
    }

    public function refund(string $reference, ?int $amount = null, string $reason = ''): never
    {
        $this->unavailable();
    }

    public function verifyWebhook(Request $request): never
    {
        $this->unavailable();
    }

    public function capabilities(): GatewayCapabilities
    {
        return new GatewayCapabilities(['CNY'], false, false, configured: false);
    }

    private function unavailable(): never
    {
        throw new GatewayNotConfiguredException(static::NAME.' is not configured.');
    }
}
