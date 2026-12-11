<?php

namespace App\Notifications\User\Collection;

use App\Constants\Notifications;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CollectionNotification extends Notification
{
    use Queueable;

    public function __construct(
        private Collection $collection,
        private User $actor,
        private string $action,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $messageKey = match ($this->action) {
            'published' => 'published',
            'post-added' => 'post_added',
            'followed' => 'followed',
        };

        return [
            'message_group' => 'collection',
            'message_key' => $messageKey,
            'message_params' => ['title' => $this->collection->title],
            'actor' => [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'avatar_url' => $this->actor->avatar_url,
                'username' => $this->actor->username,
                'type' => 'user',
                'verified' => $this->actor->isVerified(),
            ],
            'entity' => [
                'id' => $this->collection->id,
                'slug' => $this->collection->slug,
                'title' => $this->collection->title,
            ],
            'metadata' => [
                'is_viewable' => true,
            ],
        ];
    }

    public function databaseType(): string
    {
        return match ($this->action) {
            'published' => Notifications::COLLECTION_PUBLISHED,
            'post-added' => Notifications::COLLECTION_POST_ADDED,
            'followed' => Notifications::COLLECTION_FOLLOWED,
        };
    }
}
