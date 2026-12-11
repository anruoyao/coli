<?php

namespace App\Actions\Collection;

use App\Events\User\Collection\CollectionFollowed;
use App\Events\User\Collection\CollectionUnfollowed;
use App\Models\Collection;
use App\Models\CollectionFollower;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class FollowCollection
{
    public function execute(User $follower, Collection $collection): Collection
    {
        return DB::transaction(function () use ($follower, $collection) {
            $follower = User::active()->lockForUpdate()->findOrFail($follower->id);
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            Gate::forUser($follower)->authorize('view', $collection);
            abort_if($collection->user_id === $follower->id, 403, __('collections.cannot_follow_own'));

            $membership = CollectionFollower::firstOrCreate([
                'collection_id' => $collection->id,
                'user_id' => $follower->id,
            ]);
            $collection->syncFollowersCount();

            if ($membership->wasRecentlyCreated) {
                CollectionFollowed::dispatch($collection, $follower);
            }

            return $collection;
        }, 3);
    }

    public function unfollow(User $follower, Collection $collection): void
    {
        DB::transaction(function () use ($follower, $collection) {
            $collection = Collection::lockForUpdate()->findOrFail($collection->id);
            $membership = CollectionFollower::where('collection_id', $collection->id)->where('user_id', $follower->id);
            if ($membership->delete()) {
                $collection->syncFollowersCount();
                CollectionUnfollowed::dispatch($collection, $follower);
                return;
            }

            Gate::forUser($follower)->authorize('view', $collection);
        }, 3);
    }
}
