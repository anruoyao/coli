<?php

namespace App\Services\Payment\DTO;

use App\Enums\Payment\IntentStatus;

final readonly class PaymentIntentResult
{
    public function __construct(
        public ?string $referenceId,
        public bool $success,
        public string $url = '',
        public string $message = '',
        public array $data = [],
        public IntentStatus $status = IntentStatus::Pending,
        public ?int $amount = null,
        public ?string $currency = null,
        public ?string $clientSecret = null,
        public ?int $expiresAt = null,
    ) {}

    public function isHostedCheckout(): bool
    {
        return $this->url !== '';
    }
}
