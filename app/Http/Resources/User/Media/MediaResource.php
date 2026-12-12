<?php

namespace App\Http\Resources\User\Media;

use Illuminate\Support\Arr;
use App\Enums\Post\PostStatus;
use App\Http\Middleware\EnsureAgeVerified;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $post = $this->resource->getRelations()['mediaable'] ?? null;
        $hidden = $post instanceof Post && ($post->status === PostStatus::DMCA_REMOVED
            || ($post->isNsfw() && ! EnsureAgeVerified::isVerified($request)));

        $mediaItem = [
            'id' => $this->id,
            'order' => (int) $this->order,
            'mediaable_id' => $this->mediaable_id,
            'source_url' => $hidden ? null : $this->source_url,
            'extension' => $this->extension,
            'type' => $this->type->value,
            'size' => $this->size,
            'status' => $this->status->value,
            'thumbnail_url' => $hidden ? null : $this->thumbnail_url,
            'thumbnail_size' => $this->thumbnail_size,
            'lqip_base64' => $hidden ? null : $this->lqip_base64,
            'metadata' => $this->getMetadata($this->metadata)
        ];

        return $mediaItem;
    }

    private function getMetadata(array $metadata)
    {
        if(is_array($metadata)) {
            if($this->type->isVideo()) {
                $metadata = Arr::only($metadata, [
                    'duration',
                    'is_portrait'
                ]);
            }

            return $metadata;
        }
        
        return [];
    }
}