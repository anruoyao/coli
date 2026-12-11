<?php

namespace App\Listeners\User\Collection;

use App\Events\User\Collection\CollectionFollowed;
use App\Notifications\User\Collection\CollectionNotification;

class HandleCollectionFollowed
{
    public function handle(CollectionFollowed $event): void
    {
        $event->collection->loadMissing('owner');
        if ($event->collection->owner && $event->collection->owner->id !== $event->follower->id) {
            $event->collection->owner->notify(new CollectionNotification($event->collection, $event->follower, 'followed'));
        }
    }
}
