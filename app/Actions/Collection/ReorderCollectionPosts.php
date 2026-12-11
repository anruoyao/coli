<?php

namespace App\Actions\Collection;

use App\Models\Collection;
use App\Models\CollectionPost;
use App\Models\User;
use App\Services\Collection\CollectionPosts;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReorderCollectionPosts
{
    public function __construct(private CollectionPosts $posts) {}

    /** @param list<int> $postIds */
    public function execute(User $actor, Collection $collection, array $postIds): Collection
    {
        return DB::transaction(function () use ($actor, $collection, $postIds) {
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            Gate::forUser($actor)->authorize('update', $collection);

            $items = $this->posts->ordered($collection)->keyBy('post_id');
            $requested = collect($postIds);
            if ($requested->duplicates()->isNotEmpty() || $requested->diff($items->keys())->isNotEmpty() || $items->keys()->diff($requested)->isNotEmpty()) {
                throw ValidationException::withMessages(['post_ids' => __('collections.invalid_post_order')]);
            }

            $orderedItems = $requested->map(fn (int $postId) => $items[$postId]);
            $this->posts->savePositions($orderedItems);

            return $collection;
        }, 3);
    }
}
