<?php

namespace App\Actions\Collection;

use App\Events\User\Collection\CollectionPostAdded;
use App\Models\Collection;
use App\Models\CollectionPost;
use App\Models\Post;
use App\Models\User;
use App\Services\Collection\CollectionCache;
use App\Services\Collection\CollectionPosts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AddPostToCollection
{
    public function __construct(private CollectionPosts $posts, private CollectionCache $cache) {}

    public function execute(User $actor, Collection $collection, Post $post, array $attributes = []): Collection
    {
        return DB::transaction(function () use ($actor, $collection, $post, $attributes) {
            $post = $this->posts->visibleTo(Post::query(), $actor)->lockForUpdate()->findOrFail($post->id);
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            Gate::forUser($actor)->authorize('update', $collection);

            $items = $this->posts->ordered($collection);
            $item = $items->firstWhere('post_id', $post->id);
            $isNew = $item === null;

            if ($isNew) {
                $item = CollectionPost::create([
                    'collection_id' => $collection->id,
                    'post_id' => $post->id,
                    'position' => $items->count(),
                    'note' => $attributes['note'] ?? null,
                ]);
            } elseif (array_key_exists('note', $attributes)) {
                $item->note = $attributes['note'];
                $item->save();
            }

            $position = $attributes['position'] ?? $items->search(fn (CollectionPost $entry) => $entry->id === $item->id);
            $items = $items->reject(fn (CollectionPost $entry) => $entry->id === $item->id)->values();
            $items->splice($position === false ? $items->count() : min($position, $items->count()), 0, [$item]);
            $this->posts->savePositions($items);
            $collection->syncPostsCount();
            $this->cache->forget($collection);

            if ($isNew) {
                CollectionPostAdded::dispatch($collection, $post);
            }

            return $collection;
        }, 3);
    }

    public function remove(User $actor, Collection $collection, Post $post): Collection
    {
        return DB::transaction(function () use ($actor, $collection, $post) {
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            Gate::forUser($actor)->authorize('update', $collection);
            CollectionPost::where('collection_id', $collection->id)->where('post_id', $post->id)->delete();
            $this->posts->savePositions($this->posts->ordered($collection));
            $collection->syncPostsCount();
            $this->cache->forget($collection);

            return $collection;
        }, 3);
    }
}
