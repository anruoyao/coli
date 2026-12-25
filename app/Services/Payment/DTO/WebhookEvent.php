<?php

namespace App\Services\Payment\DTO;

use App\Enums\Payment\IntentStatus;

final readonly class WebhookEvent
{
    public function __construct(
        public string $id,
        public string $type,
        public array $payload,
        public ?string $reference = null,
        public ?IntentStatus $status = null,
        public ?int $amount = null,
        public ?string $currency = null,
        public ?RefundResult $refund = null,
        public ?string $intentUuid = null,
    ) {}
}
