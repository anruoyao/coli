<?php

namespace App\Services\Post;

use App\Enums\Post\PostStatus;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ScheduledPostPublisher
{
    public function publish(Post|int $post): ?Post
    {
        $published = DB::transaction(function () use ($post) {
            $scheduled = Post::query()
                ->whereKey($post instanceof Post ? $post->id : $post)
                ->where('status', PostStatus::SCHEDULED)
                ->lockForUpdate()
                ->first();

            if (! $scheduled) {
                return null;
            }

            $scheduled->status = $scheduled->type->isVideo()
                ? PostStatus::PROCESSING_VIDEO
                : PostStatus::ACTIVE;
            $scheduled->published_at = now();
            $scheduled->scheduled_at = null;
            $scheduled->save();

            $scheduled->user()->increment('publications_count');

            return $scheduled->refresh();
        }, 3);

        if (! $published) {
            return null;
        }

        Cache::forget('post:'.$published->id);
        Cache::forget('post:hash:'.$published->hash_id);
        event(new PostCreatedEvent($published));

        return $published;
    }
}
