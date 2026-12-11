<?php

namespace App\Http\Resources\Cosplay;

use App\Http\Resources\Guest\GuestMediaResource;
use App\Enums\Cosplay\EntryStatus;
use App\Http\Resources\Guest\GuestUserPreviewResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CosplayWorkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'post_id' => $this->post_id,
            'character_id' => $this->character_id,
            'series_id' => $this->series_id,
            'character' => $this->character?->status === EntryStatus::ACTIVE
                ? $this->character->only(['id', 'name', 'slug']) : null,
            'series' => $this->series?->status === EntryStatus::ACTIVE
                ? $this->series->only(['id', 'name', 'slug']) : null,
            'costume_version' => $this->costume_version,
            'event_id' => $this->event_id,
            'event_name' => $this->event_name,
            'shooting_date' => $this->shooting_date?->toDateString(),
            'location' => $this->location,
            'credits' => $this->credits ?? [],
            'post' => $this->whenLoaded('post', fn () => [
                'id' => $this->post->id,
                'hash_id' => $this->post->hash_id,
                'type' => $this->post->type->value,
                'content' => e($this->post->content),
                'is_sensitive' => $this->post->is_sensitive,
                'date' => ['iso' => $this->post->created_at->getIso()],
                'relations' => [
                    'user' => GuestUserPreviewResource::make($this->post->user),
                    'media' => GuestMediaResource::collection($this->post->media),
                ],
            ]),
        ];
    }
}
