<?php

namespace App\Listeners\User\Tag;

use App\Events\User\Tag\TaggedPostPublished;
use App\Models\Post;
use App\Services\Tag\TagService;

class NotifyTagFollowers
{
    public function handle(TaggedPostPublished $event): void
    {
        $post = Post::with('user')->find($event->postId);
        if ($post) {
            app(TagService::class)->notifyFollowers($post);
        }
    }
}
