<?php

namespace App\Services\Post;

use App\Enums\Post\PostStatus;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Models\Post;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ScheduledPostPublisher
{
    public function publish(Post|int $post, bool $dueOnly = false): ?Post
    {
        $published = DB::transaction(function () use ($post, $dueOnly) {
            // Internal/CLI scheduling also must not generate a view on retrieval.
            $scheduled = Post::withoutEvents(fn () => Post::query()
                ->whereKey($post instanceof Post ? $post->id : $post)
                ->when($post instanceof Post, fn ($query) => $query->where('user_id', $post->user_id))
                ->where('status', PostStatus::SCHEDULED)
                ->lockForUpdate()
                ->first());

            // A worker's due selection may be stale if an owner rescheduled before it acquired the row lock.
            if (! $scheduled || ($dueOnly && (! $scheduled->scheduled_at || $scheduled->scheduled_at->isFuture()))) {
                return null;
            }

            $scheduled->status = $scheduled->type->isVideo()
                ? PostStatus::PROCESSING_VIDEO
                : PostStatus::ACTIVE;
            $scheduled->published_at = now();
            $scheduled->scheduled_at = null;
            $scheduled->save();

            $scheduled->user()->increment('publications_count');

            return Post::withoutEvents(fn () => $scheduled->refresh());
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
