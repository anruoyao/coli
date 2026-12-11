<?php

namespace App\Http\Resources\User\Collection;

use App\Http\Resources\User\User\UserPreviewResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cover = $this->cover;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'visibility' => $this->visibility->value,
            'status' => $this->status->value,
            'published_at' => $this->published_at?->toIso8601String(),
            'cover_media_id' => $cover?->id,
            'cover' => $cover ? [
                'id' => $cover->id,
                'source_url' => $cover->source_url,
                'thumbnail_url' => $cover->thumbnail_url,
                'lqip_base64' => $cover->lqip_base64,
            ] : null,
            'posts_count' => $this->posts_count,
            'followers_count' => $this->followers_count,
            'is_following' => (bool) $this->is_following,
            'owner' => UserPreviewResource::make($this->owner),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'seo_keywords' => $this->seo_keywords,
            'settings' => $this->when($request->user()?->id === $this->user_id, $this->settings),
            'posts' => CollectionPostResource::collection($this->whenLoaded('posts')),
        ];
    }
}
