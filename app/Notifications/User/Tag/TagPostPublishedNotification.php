<?php

namespace App\Notifications\User\Tag;

use App\Constants\Notifications;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TagPostPublishedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private Tag $tag,
        private User $actor,
        private Post $post,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'message_group' => 'tag',
            'message_key' => 'post_published',
            'message_params' => ['name' => $this->tag->name],
            'actor' => [
                'id' => $this->actor->id,
                'name' => $this->actor->name,
                'avatar_url' => $this->actor->avatar_url,
                'username' => $this->actor->username,
                'type' => 'user',
                'verified' => $this->actor->isVerified(),
            ],
            'entity' => [
                'id' => $this->post->id,
                'hash_id' => $this->post->hashId,
                'tag' => $this->tag->name,
                'slug' => $this->tag->slug,
                'content' => $this->post->content !== '' ? mb_substr($this->post->content, 0, 80) : null,
            ],
            'metadata' => ['is_viewable' => true],
        ];
    }

    public function databaseType(): string
    {
        return Notifications::TAG_POST_PUBLISHED;
    }
}
