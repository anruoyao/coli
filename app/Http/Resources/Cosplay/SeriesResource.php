<?php

namespace App\Http\Resources\Cosplay;

use App\Http\Resources\Guest\GuestMediaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SeriesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'aliases' => $this->aliases,
            'description' => $this->description,
            'status' => $this->status->value,
            'cover_media_id' => $this->cover?->id,
            'cover' => $this->cover ? GuestMediaResource::make($this->cover) : null,
        ];
    }
}
