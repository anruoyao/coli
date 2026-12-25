<?php

namespace App\Http\Resources\CreatorEconomy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CreatorWithdrawalResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'amount' => (string) $this->amount,
            'fee' => (string) $this->fee, 'to_pay' => (string) $this->to_pay,
            'currency' => 'CNY', 'method' => $this->method, 'status' => $this->status,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
