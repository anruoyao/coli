<?php

namespace App\Services\Post;

use App\Enums\Post\PostStatus;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Models\Post;
use App\Services\Censor\PostPublicationGuard;
use App\Services\Censor\PostPublicationRejectionService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduledPostPublisher
{
    public function publish(Post|int $post, bool $dueOnly = false): ?Post
    {
        $postId = $post instanceof Post ? $post->id : $post;
        $blockedDuePost = false;
        $blockedDueNotification = null;

        $published = DB::transaction(function () use ($post, $dueOnly, &$blockedDuePost, &$blockedDueNotification) {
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

            $decision = app(PostPublicationGuard::class)->inspectPost($scheduled, 'scheduled_publish');
            if ($decision->blocked) {
                if (! $dueOnly) {
                    throw ValidationException::withMessages([
                        'content' => [__('api/editor.forbidden_word_blocked')],
                    ]);
                }

                app(PostPublicationRejectionService::class)->rejectLockedPost($scheduled, $decision, 'scheduled');

                $blockedDuePost = true;
                $blockedDueNotification = [
                    (int) $scheduled->id,
                    (int) $scheduled->user_id,
                    (string) $scheduled->hash_id,
                ];

                return null;
            }

            $scheduled->status = ($scheduled->type->isVideo() || $scheduled->type->isAudio())
                ? PostStatus::PROCESSING_VIDEO
                : PostStatus::ACTIVE;
            $scheduled->published_at = now();
            $scheduled->scheduled_at = null;
            $scheduled->save();

            if ($scheduled->status === PostStatus::ACTIVE) {
                $scheduled->user()->increment('publications_count');
            }

            return Post::withoutEvents(fn () => $scheduled->refresh());
        }, 3);

        if ($blockedDuePost) {
            Cache::forget('post:'.$postId);
            if ($blockedDueNotification) {
                Cache::forget('post:hash:'.$blockedDueNotification[2]);
                app(PostPublicationRejectionService::class)->notifyAuthor(...$blockedDueNotification);
            }
        }

        if (! $published) {
            return null;
        }

        Cache::forget('post:'.$published->id);
        Cache::forget('post:hash:'.$published->hash_id);
        event(new PostCreatedEvent($published));

        return $published;
    }
}
