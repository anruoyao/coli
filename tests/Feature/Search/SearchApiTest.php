<?php

namespace Tests\Feature\Search;

use App\Models\Collection;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
    }

    public function test_search_returns_posts_users_tags_and_collections(): void
    {
        $term = 'mixed'.Str::lower(Str::random(12));
        $author = $this->makeAuthor($term);
        $post = $this->makePost($author, $term.' painted study');
        $tag = Tag::create(['name' => $term, 'slug' => $term, 'status' => 'active']);
        $collection = $this->makeCollection($author, $term.' collection');

        $response = $this->getJson('/api/v1/search?q='.$term)->assertOk();
        $types = collect($response->json('data'))->pluck('type')->unique()->all();

        $this->assertContains('posts', $types);
        $this->assertContains('users', $types);
        $this->assertContains('tags', $types);
        $this->assertContains('collections', $types);
        $response->assertJsonFragment(['id' => $post->id, 'type' => 'posts'])
            ->assertJsonFragment(['id' => $tag->id, 'type' => 'tags'])
            ->assertJsonFragment(['id' => $collection->id, 'type' => 'collections']);
    }

    public function test_search_excludes_nsfw_private_collections_and_hidden_profiles(): void
    {
        $term = 'private'.Str::lower(Str::random(12));
        $author = $this->makeAuthor('author'.$term);
        $publicPost = $this->makePost($author, $term.' public', ['content_rating' => 'general']);
        $this->makePost($author, $term.' nsfw', ['content_rating' => 'nsfw', 'is_sensitive' => true]);
        $private = $this->makeCollection($author, $term.' private', ['visibility' => 'private']);
        $hiddenUser = $this->makeAuthor($term.'hidden');
        $hiddenUser->privacySettings()->create(['search_privacy' => true]);

        $response = $this->getJson('/api/v1/search?q='.$term)->assertOk();
        $results = collect($response->json('data'));

        $this->assertTrue($results->contains(fn (array $item) => $item['type'] === 'posts' && $item['id'] === $publicPost->id));
        $this->assertFalse($results->contains(fn (array $item) => $item['type'] === 'collections' && $item['id'] === $private->id));
        $this->assertFalse($results->contains(fn (array $item) => $item['type'] === 'users' && $item['id'] === $hiddenUser->id));
        $this->assertFalse(collect($response->json('data'))->contains(
            fn (array $item) => $item['type'] === 'posts' && $item['title'] === $term.' nsfw'
        ));
    }

    public function test_search_matches_chinese_and_english_terms(): void
    {
        $author = $this->makeAuthor('language'.Str::lower(Str::random(12)));
        $english = $this->makePost($author, 'Moonlit watercolor reference');
        $chinese = $this->makePost($author, '月光下的水彩参考作品');

        $this->getJson('/api/v1/search?q=watercolor&type=posts')
            ->assertOk()->assertJsonFragment(['id' => $english->id, 'type' => 'posts']);
        $this->getJson('/api/v1/search?q=水彩&type=posts')
            ->assertOk()->assertJsonFragment(['id' => $chinese->id, 'type' => 'posts']);
    }

    public function test_empty_search_returns_popular_results_and_short_terms_are_rejected(): void
    {
        $author = $this->makeAuthor('popular'.Str::lower(Str::random(12)));
        $popular = $this->makePost($author, 'Popular result', ['comments_count' => 1000000]);

        $this->getJson('/api/v1/search?type=posts')
            ->assertOk()->assertJsonPath('data.0.id', $popular->id);
        $this->getJson('/api/v1/search?q=x')->assertUnprocessable();
    }

    public function test_verified_viewers_can_include_nsfw_posts(): void
    {
        $term = 'verified'.Str::lower(Str::random(12));
        $author = $this->makeAuthor('author'.$term);
        $nsfwPost = $this->makePost($author, $term.' nsfw result', ['content_rating' => 'nsfw', 'is_sensitive' => true]);
        $viewer = $this->makeAuthor('viewer'.Str::lower(Str::random(12)));

        $this->getJson('/api/v1/search?q='.$term.'&type=posts&nsfw=1')
            ->assertOk()->assertJsonMissing(['id' => $nsfwPost->id, 'type' => 'posts']);

        $viewer->age_verified_at = now();
        $viewer->save();
        $this->actingAs($viewer, 'sanctum');

        $this->getJson('/api/v1/search?q='.$term.'&type=posts&nsfw=1')
            ->assertOk()->assertJsonFragment(['id' => $nsfwPost->id, 'type' => 'posts']);
    }

    public function test_time_engagement_and_sort_filters_apply_to_results(): void
    {
        $term = 'filters'.Str::lower(Str::random(12));
        $author = $this->makeAuthor('filter-author'.Str::lower(Str::random(8)));
        $oldPopular = $this->makePost($author, $term.' older', [
            'created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10), 'comments_count' => 20,
        ]);
        $newPost = $this->makePost($author, $term.' newer', ['created_at' => now(), 'updated_at' => now()]);

        $this->getJson('/api/v1/search?q='.$term.'&type=posts&sort=latest')
            ->assertOk()->assertJsonPath('data.0.id', $newPost->id);
        $this->getJson('/api/v1/search?q='.$term.'&type=posts&time=week')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $newPost->id);
        $this->getJson('/api/v1/search?q='.$term.'&type=posts&engagement=10')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $oldPopular->id);
    }

    public function test_suggestions_are_limited_to_eight_results(): void
    {
        $term = 'suggest'.Str::lower(Str::random(12));
        $author = $this->makeAuthor('suggestion-author'.Str::lower(Str::random(8)));
        for ($index = 0; $index < 12; $index++) {
            $this->makePost($author, $term.' result '.$index);
        }

        $this->getJson('/api/v1/search/suggest?q='.$term)
            ->assertOk()->assertJsonCount(8, 'data');
    }

    public function test_search_pages_results_without_duplicates(): void
    {
        $term = 'paging'.Str::lower(Str::random(12));
        $author = $this->makeAuthor('paging-author'.Str::lower(Str::random(8)));
        for ($index = 0; $index < 22; $index++) {
            $this->makePost($author, $term.' result '.$index);
        }

        $firstPage = $this->getJson('/api/v1/search?q='.$term.'&type=posts&page=1')->assertOk();
        $secondPage = $this->getJson('/api/v1/search?q='.$term.'&type=posts&page=2')->assertOk();
        $firstIds = collect($firstPage->json('data'))->pluck('id');
        $secondIds = collect($secondPage->json('data'))->pluck('id');

        $this->assertCount(20, $firstIds);
        $this->assertCount(2, $secondIds);
        $this->assertSame([], $firstIds->intersect($secondIds)->all());
        $secondPage->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.has_more', false);
    }

    private function makeAuthor(string $username): User
    {
        return User::create([
            'first_name' => 'Search',
            'last_name' => 'Creator',
            'username' => Str::limit($username, 30, ''),
            'email' => Str::lower(Str::random(16)).'@example.com',
            'password' => 'test-password',
            'status' => 'active',
            'type' => 'author',
            'tips' => [],
        ]);
    }

    private function makePost(User $author, string $content, array $attributes = []): Post
    {
        return Post::create(array_merge([
            'user_id' => $author->id,
            'content' => $content,
            'type' => 'text',
            'status' => 'active',
            'content_rating' => 'general',
        ], $attributes));
    }

    private function makeCollection(User $author, string $title, array $attributes = []): Collection
    {
        return Collection::create(array_merge([
            'user_id' => $author->id,
            'title' => $title,
            'description' => 'A public search collection',
            'visibility' => 'public',
            'status' => 'published',
        ], $attributes));
    }
}
