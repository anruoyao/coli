<?php

namespace App\Http\Resources\CreatorEconomy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price_cents' => $this->price_cents,
            'currency' => $this->currency,
            'interval' => $this->interval->value,
            'perks' => $this->perks ?? [],
            'status' => $this->status->value,
            'is_featured' => $this->is_featured,
            'creator' => $this->whenLoaded('creator', fn () => [
                'id' => $this->creator->id,
                'username' => $this->creator->username,
                'name' => $this->creator->name,
            ]),
        ];
    }
}
