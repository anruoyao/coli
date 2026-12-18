<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Resources\User\Chat;

use App\Http\Resources\User\Media\MediaResource;
use App\Http\Resources\User\Morph\LinkSnapshotResource;
use App\Http\Resources\User\Timeline\ReactionCollection;
use App\Http\Resources\User\User\UserPreviewResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isDeleted = (bool) $this->is_deleted;
        $parentData = $isDeleted ? null : $this->getParentMessageData();

        $messageData = [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'chat_uuid' => $this->chat_uuid,
            'content' => $isDeleted ? '' : $this->content,
            'type' => $this->type,
            'has_parent' => $parentData !== null,
            'relations' => [
                'user' => UserPreviewResource::make($this->user),
                'reactions' => $isDeleted ? [] : ReactionCollection::make($this->reactions),
                'parent' => $parentData,
                'participant' => [
                    'color' => $this->participant->metadata['color']
                ],
                'media' => []
            ],
            'date' => [
                'iso' => $this->created_at->getIso(),
                'raw' => $this->created_at->getTimestamp(),
                'time' => $this->created_at->getTime(),
                'time_ago' => $this->created_at->getTimeAgo(),
                'generic' => $this->created_at->getGeneric(),
                'date' => $this->created_at->getDate()
            ],
            'meta' => [
                'is_deleted' => $isDeleted,
                'permissions' => [
                    'can_edit' => false,
                    'can_delete' => true
                ],
                'is_translatable' => ! $isDeleted && $this->isMessageTranslatable()
            ]
        ];

        if(! $isDeleted && $this->media) {
            $messageData['relations']['media'] = MediaResource::make($this->media);
        }

        if(! $isDeleted && $this->linkSnapshot) {
            $messageData['relations']['link_snapshot'] = LinkSnapshotResource::make($this->linkSnapshot);
        }

        return $messageData;
    }

    private function getParentMessageData(): ?array
    {
        if($this->parent) {
            return [
                'id' => $this->parent->id,
                'content' => $this->parent->is_deleted ? '' : Str::limit($this->parent->content, 120),
                'type' => $this->parent->type,
                'meta' => ['is_deleted' => $this->parent->is_deleted],
                'relations' => [
                    'media' => $this->parent->is_deleted ? [] : MediaResource::make($this->parent->media)
                ],
                'user' => [
                    'name' => $this->parent->user->name,
                    'username' => $this->parent->user->username,
                    'id' => $this->parent->user->id
                ],
                'participant' => [
                    'color' => $this->parent->participant->metadata['color']
                ]
            ];
        }

        return null;
    }
}
