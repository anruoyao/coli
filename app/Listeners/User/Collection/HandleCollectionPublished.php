<?php

namespace App\Listeners\User\Collection;

use App\Events\User\Collection\CollectionPublished;
use App\Notifications\User\Collection\CollectionNotification;

class HandleCollectionPublished
{
    public function handle(CollectionPublished $event): void
    {
        $event->collection->loadMissing('owner', 'followers');
        foreach ($event->collection->followers as $follower) {
            if ($follower->id !== $event->collection->user_id) {
                $follower->notify(new CollectionNotification($event->collection, $event->collection->owner, 'published'));
            }
        }
    }
}
