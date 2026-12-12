<?php

namespace App\Services\Payment\DTO;

final readonly class GatewayCapabilities
{
    public function __construct(
        public array $currencies,
        public bool $refunds,
        public bool $webhooks,
        public bool $configured = true,
    ) {}
}
