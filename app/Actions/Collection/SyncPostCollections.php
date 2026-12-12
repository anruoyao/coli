<?php

namespace App\Actions\Collection;

use App\Events\User\Collection\CollectionPostAdded;
use App\Models\Collection;
use App\Models\Post;
use App\Models\User;
use App\Services\Collection\CollectionCache;
use App\Services\Collection\CollectionPosts;
use Illuminate\Validation\ValidationException;

class SyncPostCollections
{
    public function __construct(private CollectionPosts $posts, private CollectionCache $cache) {}

    // The caller holds the post lock inside the publish or edit transaction.
    public function execute(User $actor, Post $post, array $collectionIds): void
    {
        $requested = collect($collectionIds)->map(fn ($id) => (int) $id)->unique();
        $owned = $post->collections()->where('collections.user_id', $actor->id)->pluck('collections.id');
        $collections = Collection::where('user_id', $actor->id)
            ->whereKey($owned->merge($requested)->unique()->all())
            ->orderBy('id')->lockForUpdate()->get();

        if ($requested->diff($collections->modelKeys())->isNotEmpty()) {
            throw ValidationException::withMessages(['collections' => __('api/collection.selection_invalid')]);
        }

        foreach ($collections as $collection) {
            $items = $this->posts->ordered($collection);
            $item = $items->firstWhere('post_id', $post->id);
            $selected = $requested->contains($collection->id);

            if ($selected && ! $item) {
                $collection->posts()->attach($post->id, ['position' => ($items->last()?->position ?? -1) + 1]);
                $collection->posts_count = $items->count() + 1;
                $collection->save();
                $this->cache->forget($collection);
                CollectionPostAdded::dispatch($collection, $post);
            } elseif (! $selected && $item) {
                $item->delete();
                $remaining = $items->reject(fn ($entry) => $entry->id === $item->id);
                $this->posts->savePositions($remaining);
                $collection->posts_count = $remaining->count();
                $collection->save();
                $this->cache->forget($collection);
            }
        }
    }
}
