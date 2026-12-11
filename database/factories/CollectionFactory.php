<?php

namespace Database\Factories;

use App\Models\Collection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Collection>
 */
class CollectionFactory extends Factory
{
    protected $model = Collection::class;

    public function definition(): array
    {
        return [
            'user_id' => User::query()->active()->inRandomOrder()->value('id'),
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->optional()->paragraph(),
            'visibility' => 'public',
            'status' => 'published',
            'settings' => null,
            'seo_title' => null,
            'seo_description' => null,
            'seo_keywords' => null,
        ];
    }
}
