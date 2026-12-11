<?php

namespace App\Services\Collection;

use App\Models\Collection;
use App\Models\CollectionFollower;
use App\Models\CollectionPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CollectionMembershipCleanup
{
    public function deletePost(Post $post): void
    {
        DB::transaction(function () use ($post) {
            if (! Post::lockForUpdate()->find($post->id)) {
                return;
            }

            $ids = CollectionPost::where('post_id', $post->id)->pluck('collection_id');
            $collections = Collection::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $post->delete();

            foreach ($collections as $collection) {
                $collection->syncPostsCount();
            }
        }, 3);
    }

    public function deleteUser(User $user): ?bool
    {
        return DB::transaction(function () use ($user) {
            if (! User::lockForUpdate()->find($user->id)) {
                return null;
            }

            $ids = CollectionFollower::where('user_id', $user->id)->pluck('collection_id');
            $collections = Collection::withTrashed()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
            $deleted = $user->delete();

            foreach ($collections as $collection) {
                $collection->syncFollowersCount();
            }

            return $deleted;
        }, 3);
    }
}
