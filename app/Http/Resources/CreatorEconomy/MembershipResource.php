<?php

namespace App\Http\Resources\CreatorEconomy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MembershipResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'started_at' => $this->started_at?->toIso8601String(),
            'current_period_end' => $this->current_period_end?->toIso8601String(),
            'canceled_at' => $this->canceled_at?->toIso8601String(),
            'subscriber' => $this->whenLoaded('subscriber', fn () => [
                'id' => $this->subscriber->id,
                'username' => $this->subscriber->username,
                'name' => $this->subscriber->name,
                'avatar_url' => $this->subscriber->avatar_url,
            ]),
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'username' => $this->creator->username,
                'name' => $this->creator->name,
                'avatar_url' => $this->creator->avatar_url,
            ]),
            'plan' => PlanResource::make($this->whenLoaded('plan')),
        ];
    }
}
