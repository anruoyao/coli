<?php

namespace App\Http\Resources\CreatorEconomy;

use App\Http\Resources\User\User\UserPreviewResource;
use App\Http\Resources\Payments\PaymentIntentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GiftTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'amount_cents' => $this->amount_cents,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'message' => $this->message,
            'post_id' => $this->post_id,
            'gift' => GiftResource::make($this->whenLoaded('gift')),
            'sender' => UserPreviewResource::make($this->whenLoaded('sender')),
            'recipient' => UserPreviewResource::make($this->whenLoaded('recipient')),
            'payment_intent' => PaymentIntentResource::make($this->whenLoaded('paymentIntent')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
