<?php

namespace App\Services\Payment\DTO;

use App\Enums\Payment\RefundStatus;

final readonly class RefundResult
{
    public function __construct(
        public string $reference,
        public int $amount,
        public string $currency,
        public RefundStatus $status,
    ) {}
}
