<?php

namespace Tests\Feature\Explore;

use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\Post;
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
        $older = $this->makePost($author, "Keyword $suffix", ['created_at' => now()->subDay(), 'views_count' => 100]);
        $newer = $this->makePost($author, "Keyword $suffix", ['created_at' => now(), 'views_count' => 1]);
        $this->actingAs($author, 'sanctum');

        $this->postJson('/api/explore/posts', ['filter' => ['query' => $suffix, 'sort' => 'latest']])
            ->assertOk()->assertJsonPath('data.0.id', $newer->id)->assertJsonPath('data.1.id', $older->id);
        $this->postJson('/api/explore/posts', ['filter' => ['query' => $suffix, 'sort' => 'popular']])
            ->assertOk()->assertJsonPath('data.0.id', $older->id);
        $this->postJson('/api/explore/posts', ['filter' => ['query' => $suffix, 'type' => 'video']])
            ->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/explore/posts', ['filter' => ['sort' => 'invalid']])->assertUnprocessable();
    }

    public function test_discovery_finds_complete_unicode_hashtags(): void
    {
        $suffix = Str::lower(Str::random(14));
        $author = $this->author($suffix);
        $tag = '#标签_'.$suffix;
        $tagged = $this->makePost($author, "制作笔记（{$tag}）");
        $this->makePost($author, $tag.'_extended');
        $this->makePost($author, "prefix$tag");
        $this->makePost($author, substr($tag, 1));
        $this->actingAs($author, 'sanctum');

        $this->postJson('/api/explore/posts', ['filter' => ['query' => $tag]])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $tagged->id);
    }

    public function test_media_filter_preserves_profile_paging_and_guest_posts(): void
    {
        $suffix = Str::lower(Str::random(14));
        $author = $this->author($suffix);
        $text = $this->makePost($author, 'Text post');
        $first = $this->makePost($author, 'First image', ['type' => 'image']);
        $second = $this->makePost($author, 'Second image', ['type' => 'image']);
        config(['post.paginate_per' => 1]);
        $service = app(ProfilePostService::class);
        $query = Post::timelineFormatPosts()->where('user_id', $author->id);
        $page = $service->page($query, 'media', 0);
        $this->assertSame([$second->id], $page['posts']->pluck('id')->all());
        $this->assertTrue($page['meta']['has_more']);
        $next = $service->page($query, 'media', $page['meta']['next_cursor']);
        $this->assertSame([$first->id], $next['posts']->pluck('id')->all());
        $this->assertFalse($next['meta']['has_more']);
        $guestPost = GuestContentScope::findById($second->id);
        $data = GuestPostResource::make($guestPost)->resolve(request());
        $this->assertSame($second->id, $data['id']);
        $this->actingAs($author, 'sanctum');
        $this->getJson('/api/profile/profile/posts?'.http_build_query(['id' => $author->id, 'filter' => ['type' => 'media']]))
            ->assertOk()->assertJsonPath('data.0.id', $second->id)->assertJsonMissing(['id' => $text->id]);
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
