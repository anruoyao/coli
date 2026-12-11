<?php

namespace Database\Factories;

use App\Models\Collection;
use App\Models\CollectionPost;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CollectionPost>
 */
class CollectionPostFactory extends Factory
{
    protected $model = CollectionPost::class;

    public function definition(): array
    {
        return [
            'collection_id' => Collection::query()->inRandomOrder()->value('id'),
            'post_id' => Post::query()->active()->excludeAds()->inRandomOrder()->value('id'),
            'position' => 0,
            'note' => null,
        ];
    }
}
