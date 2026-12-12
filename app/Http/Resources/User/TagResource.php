<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TagResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'aliases' => $this->whenLoaded('aliases', fn () => $this->aliases->pluck('name')->values()),
            'slug' => $this->slug,
            'description' => $this->description,
            'posts_count' => (int) $this->posts_count,
            'followers_count' => (int) $this->followers_count,
            'recent_posts_count' => (int) ($this->recent_posts_count ?? 0),
            'is_featured' => (bool) $this->is_featured,
            'status' => $this->status->value,
            'is_following' => (bool) ($this->is_following ?? false),
        ];
    }
}
