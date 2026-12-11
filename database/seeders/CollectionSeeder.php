<?php

namespace Database\Seeders;

use App\Enums\Collection\CollectionStatus;
use App\Enums\Collection\CollectionVisibility;
use App\Models\Collection;
use App\Models\CollectionPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class CollectionSeeder extends Seeder
{
    public function run(): void
    {
        $postIds = Post::query()
            ->active()
            ->excludeAds()
            ->orderBy('id')
            ->pluck('id');

        if ($postIds->isEmpty()) {
            return;
        }

        User::query()
            ->active()
            ->whereHas('posts', fn ($posts) => $posts->active()->excludeAds())
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->each(function (User $owner) use ($postIds): void {
                for ($number = 1; $number <= 3; $number++) {
                    $collection = Collection::withTrashed()->updateOrCreate(
                        [
                            'user_id' => $owner->id,
                            'title' => 'Seeded Collection '.$number,
                        ],
                        [
                            'description' => 'A seeded public collection.',
                            'visibility' => CollectionVisibility::PUBLIC,
                            'status' => CollectionStatus::PUBLISHED,
                        ]
                    );

                    if ($collection->trashed()) {
                        $collection->restore();
                    }

                    $existingPostIds = CollectionPost::query()
                        ->where('collection_id', $collection->id)
                        ->pluck('post_id');

                    foreach ($postIds->take(8) as $postId) {
                        if ($existingPostIds->contains($postId)) {
                            continue;
                        }

                        CollectionPost::create([
                            'collection_id' => $collection->id,
                            'post_id' => $postId,
                            'position' => $existingPostIds->count(),
                        ]);
                        $existingPostIds->push($postId);
                    }

                    $collection->syncPostsCount();
                }
            });
    }
}
