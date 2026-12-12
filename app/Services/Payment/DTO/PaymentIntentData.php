<?php

namespace App\Services\Payment\DTO;

final readonly class PaymentIntentData
{
    public function __construct(
        public int $amount,
        public string $currency,
        public string $description = '',
        public array $metadata = [],
        public ?string $uuid = null,
    ) {}
}
