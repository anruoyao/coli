<?php

namespace App\Listeners\User\Collection;

use App\Events\User\Collection\CollectionPostAdded;
use App\Notifications\User\Collection\CollectionNotification;

class HandleCollectionPostAdded
{
    public function handle(CollectionPostAdded $event): void
    {
        $event->collection->loadMissing('owner');
        $event->post->loadMissing('user');
        if ($event->post->user && $event->post->user->id !== $event->collection->user_id) {
            $event->post->user->notify(new CollectionNotification($event->collection, $event->collection->owner, 'post-added'));
        }
    }
}
