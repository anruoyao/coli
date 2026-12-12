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

namespace App\Http\Resources\User\Notification;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class NotificationCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return $this->collection->groupBy(function ($notification) {
            $entity = $notification->data['entity'] ?? [];
            $object = $entity['uuid'] ?? $entity['id'] ?? $entity['hash_id'] ?? $entity['slug'] ?? null;

            return $object === null
                ? $notification->id
                : json_encode([$notification->type, $object, $notification->created_at->getGeneric()], JSON_THROW_ON_ERROR);
        })->map(function ($group) use ($request) {
            $latest = NotificationResource::make($group->first())->resolve($request);
            $actorCount = $group->pluck('data.actor.id')->filter()->unique()->count();
            $unread = $group->whereNull('read_at')->count();

            return array_replace($latest, [
                'is_read' => $unread === 0,
                'unread_count' => $unread,
                'actor_count' => $actorCount,
                'count' => $group->count(),
                'items' => NotificationResource::collection($group->values())->resolve($request),
            ]);
        })->values()->all();
    }
}
