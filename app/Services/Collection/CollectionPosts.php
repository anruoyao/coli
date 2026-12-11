<?php

namespace App\Services\Collection;

use App\Models\Block;
use App\Models\Collection;
use App\Models\CollectionPost;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection as Items;

class CollectionPosts
{
    public function visibleTo(Builder $posts, ?User $viewer): Builder
    {
        $posts = $posts->active()->excludeAds()
            ->whereHas('user', fn (Builder $author) => $author->active());

        if (! $viewer) {
            return $posts;
        }

        return $posts
            ->whereNotIn('posts.user_id', Block::where('blocker_id', $viewer->id)->select('blocked_id'))
            ->whereNotIn('posts.user_id', Block::where('blocked_id', $viewer->id)->select('blocker_id'));
    }

    /** @return Items<int, CollectionPost> */
    public function ordered(Collection $collection): Items
    {
        return CollectionPost::where('collection_id', $collection->id)->orderBy('position')->orderBy('id')->lockForUpdate()->get();
    }

    /** @param Items<int, CollectionPost> $items */
    public function savePositions(Items $items): void
    {
        foreach ($items->values() as $position => $item) {
            if ($item->position !== $position) {
                $item->position = $position;
                $item->save();
            }
        }
    }
}
