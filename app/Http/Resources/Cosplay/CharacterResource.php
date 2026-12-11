<?php

namespace App\Http\Resources\Cosplay;

use App\Http\Resources\Guest\GuestMediaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CharacterResource extends JsonResource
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
            'series_id' => $this->series_id,
            'series' => $this->series?->only(['id', 'name', 'slug']),
            'avatar_media_id' => $this->avatar?->id,
            'avatar' => $this->avatar ? GuestMediaResource::make($this->avatar) : null,
            'followers_count' => $this->whenCounted('followers'),
            'is_following' => (bool) $this->is_following,
        ];
    }
}
