<?php

namespace App\Http\Resources\Payments;

use App\Enums\Payment\IntentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentIntentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $pending = $this->status === IntentStatus::Pending && $this->expires_at->isFuture();

        return [
            'uuid' => $this->uuid,
            'gateway' => $this->gateway,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'reference' => $this->reference,
            'description' => $this->description,
            'checkout_url' => $pending ? ($this->metadata['checkout_url'] ?? null) : null,
            'client_secret' => $pending ? $this->client_secret : null,
            'paid_at' => $this->paid_at?->toISOString(),
            'expires_at' => $this->expires_at->toISOString(),
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
