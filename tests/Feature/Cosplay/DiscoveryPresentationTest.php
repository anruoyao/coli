<?php

namespace Tests\Feature\Cosplay;

use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\Character;
use App\Models\Post;
use App\Models\Series;
use App\Models\User;
use App\Services\Ad\AdFeedInjectionService;
use App\Services\Profile\ProfilePostService;
use App\Support\Guest\GuestContentScope;
use App\Http\Resources\Guest\GuestPostResource;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class DiscoveryPresentationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        $this->mock(AdFeedInjectionService::class, function ($mock) {
            $mock->shouldReceive('inject')->andReturn(collect());
        });
    }

    public function test_discovery_filters_and_sort_apply_before_pagination(): void
    {
        $suffix = Str::lower(Str::random(14));
        $author = $this->author($suffix);
        $series = Series::create(['name' => "World $suffix"]);
        $character = Character::create(['name' => "Character $suffix", 'series_id' => $series->id]);
        $older = $this->makePost($author, "Keyword $suffix", ['created_at' => now()->subDay(), 'views_count' => 100]);
        $newer = $this->makePost($author, "Keyword $suffix", ['created_at' => now(), 'views_count' => 1]);
        $newer->cosplayWork()->create(['character_id' => $character->id, 'series_id' => $series->id]);
        $this->actingAs($author, 'sanctum');

        $this->postJson('/api/explore/posts', ['filter' => ['query' => $suffix, 'sort' => 'latest']])
            ->assertOk()->assertJsonPath('data.0.id', $newer->id)->assertJsonPath('data.1.id', $older->id);
        $this->postJson('/api/explore/posts', ['filter' => ['query' => $suffix, 'sort' => 'popular']])
            ->assertOk()->assertJsonPath('data.0.id', $older->id);
        $this->postJson('/api/explore/posts', ['filter' => ['character_id' => $character->id]])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.relations.cosplay_work.character.name', $character->name);
        $this->postJson('/api/explore/posts', ['filter' => ['series_id' => $series->id]])
            ->assertOk()->assertJsonCount(1, 'data');
        $this->postJson('/api/explore/posts', ['filter' => ['query' => $suffix, 'type' => 'video']])
            ->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/explore/posts', ['filter' => ['sort' => 'invalid']])->assertUnprocessable();
    }

    public function test_works_filter_preserves_profile_paging_and_guest_archive(): void
    {
        $suffix = Str::lower(Str::random(14));
        $author = $this->author($suffix);
        $character = Character::create(['name' => "Visible $suffix"]);
        $legacy = $this->makePost($author, 'Legacy text');
        $first = $this->makePost($author, 'First work');
        $second = $this->makePost($author, 'Second work');
        foreach ([$first, $second] as $post) {
            $post->cosplayWork()->create(['character_id' => $character->id]);
        }
        config(['post.paginate_per' => 1]);
        $service = app(ProfilePostService::class);
        $query = Post::timelineFormatPosts()->where('user_id', $author->id);
        $page = $service->page($query, 'works', 0);
        $this->assertSame([$second->id], $page['posts']->pluck('id')->all());
        $this->assertTrue($page['meta']['has_more']);
        $next = $service->page($query, 'works', $page['meta']['next_cursor']);
        $this->assertSame([$first->id], $next['posts']->pluck('id')->all());
        $this->assertFalse($next['meta']['has_more']);
        $guestPost = GuestContentScope::findById($second->id);
        $data = GuestPostResource::make($guestPost)->resolve(request());
        $this->assertSame($character->id, $data['relations']['cosplay_work']->resolve(request())['character']['id']);
        $this->actingAs($author, 'sanctum');
        $this->getJson('/api/profile/profile/posts?'.http_build_query(['id' => $author->id, 'filter' => ['type' => 'works']]))
            ->assertOk()->assertJsonPath('data.0.id', $second->id)->assertJsonMissing(['id' => $legacy->id]);
    }

    private function author(string $suffix): User
    {
        return User::create([
            'first_name' => 'Discovery', 'last_name' => 'Creator', 'username' => 'discovery_'.$suffix,
            'email' => $suffix.'@example.com', 'password' => 'test-password',
            'status' => 'active', 'type' => 'author', 'tips' => [],
        ]);
    }

    private function makePost(User $author, string $content, array $attributes = []): Post
    {
        return Post::create(array_merge([
            'user_id' => $author->id, 'content' => $content, 'type' => 'text',
            'status' => 'active', 'is_sensitive' => false,
        ], $attributes));
    }
}
