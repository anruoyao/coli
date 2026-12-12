<?php

namespace App\Http\Resources\CreatorEconomy;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GiftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'name' => $this->name,
            'icon' => $this->icon,
            'price_cents' => $this->price_cents,
            'currency' => $this->currency,
            'status' => $this->status->value,
            'sort' => $this->sort,
        ];
    }
}
