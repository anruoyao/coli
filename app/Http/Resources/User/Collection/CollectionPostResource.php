<?php

namespace App\Http\Resources\User\Collection;

use App\Http\Resources\User\Media\MediaResource;
use App\Http\Resources\User\User\UserPreviewResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'hash_id' => $this->hash_id,
            'type' => $this->type->value,
            'title' => $this->title,
            'content' => e($this->content),
            'is_sensitive' => $this->is_sensitive,
            'position' => $this->pivot->position,
            'sequence' => $this->pivot->position + 1,
            'note' => $this->pivot->note,
            'date' => ['iso' => $this->created_at->getIso()],
            'relations' => [
                'user' => UserPreviewResource::make($this->user),
                'media' => MediaResource::collection($this->media),
            ],
        ];
    }
}
