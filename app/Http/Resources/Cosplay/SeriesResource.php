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
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'seo_keywords' => $this->seo_keywords,
            'featured_order' => $this->featured_order,
            'status' => $this->status->value,
            'cover_media_id' => $this->cover?->id,
            'cover' => $this->cover ? GuestMediaResource::make($this->cover) : null,
        ];
    }
}
