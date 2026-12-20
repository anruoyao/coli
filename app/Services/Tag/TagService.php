<?php

namespace App\Services\Tag;

use App\Enums\Post\PostStatus;
use App\Enums\User\UserStatus;
use App\Models\Block;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Notifications\User\Tag\TagPostPublishedNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TagService
{
    public function __construct(private TagParser $parser) {}

    /** @return list<string> */
    public function extractNames(string $content): array
    {
        return $this->parser->extract($content);
    }

    /** @return Collection<int, Tag> */
    public function syncPost(Post $post, bool $enforceLimit = true): Collection
    {
        return DB::transaction(function () use ($post, $enforceLimit) {
            // Maintaining tags is not a user viewing a publication.
            $current = Post::withoutEvents(fn () => Post::lockForUpdate()->findOrFail($post->id));
            $names = $this->isCountedPost($current) ? $this->parser->extract((string) $current->content, $enforceLimit) : [];
            $tags = collect($names)->map(fn (string $name) => $this->findOrCreate($name))->unique('id');
            $oldIds = $current->tags()->pluck('tags.id')->all();
            $newIds = $tags->pluck('id')->all();
            $removedIds = array_diff($oldIds, $newIds);
            $addedIds = array_diff($newIds, $oldIds);

            Tag::whereKey(array_unique([...$oldIds, ...$newIds]))->orderBy('id')->lockForUpdate()->get();
            $current->tags()->detach($removedIds);
            Tag::whereKey($removedIds)->where('posts_count', '>', 0)->decrement('posts_count');
            $current->tags()->attach($addedIds);
            Tag::whereKey($addedIds)->increment('posts_count');
            $post->unsetRelation('tags');

            return $tags;
        }, 3);
    }

    public function detachPost(Post $post): void
    {
        DB::transaction(function () use ($post) {
            $current = Post::withoutEvents(fn () => Post::lockForUpdate()->find($post->id));
            if (! $current) {
                return;
            }
            $ids = $current->tags()->pluck('tags.id');
            Tag::whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $current->tags()->detach();
            Tag::whereKey($ids)->where('posts_count', '>', 0)->decrement('posts_count');
        }, 3);
    }

    public function findOrCreate(string $name): Tag
    {
        $name = $this->parser->normalizeName($name);
        $aliasId = DB::table('tag_aliases')->where('name', $name)->value('tag_id');
        if ($aliasId) {
            return Tag::findOrFail($aliasId);
        }

        return Tag::firstOrCreate(['slug' => $this->parser->slug($name)], ['name' => $name]);
    }

    public function notifyFollowers(Post $post): void
    {
        if ($post->status !== PostStatus::ACTIVE || $post->user?->status !== UserStatus::ACTIVE) {
            return;
        }
        $tags = $post->tags()->active()->get();
        $tagIds = $tags->pluck('id');
        User::active()->whereKeyNot($post->user_id)
            ->whereHas('followedTags', fn ($query) => $query->whereIn('tags.id', $tagIds))
            ->whereNotIn('id', Block::where('blocker_id', $post->user_id)->select('blocked_id'))
            ->whereNotIn('id', Block::where('blocked_id', $post->user_id)->select('blocker_id'))
            ->chunkById(100, function ($followers) use ($post, $tags) {
                foreach ($followers as $follower) {
                    $tag = $follower->followedTags()->active()->whereIn('tags.id', $tags->pluck('id'))->first();
                    if ($tag) {
                        $follower->notify(new TagPostPublishedNotification($tag, $post->user, $post));
                    }
                }
            });
    }

    public function isCountedPost(Post $post): bool
    {
        return ! $post->ad_id && in_array($post->status, [PostStatus::ACTIVE, PostStatus::PROCESSING_VIDEO], true);
    }
}
