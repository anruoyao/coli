<?php

namespace Tests\Feature\Collections;

use App\Events\User\Timeline\PostCreatedEvent;
use App\Models\Collection;
use App\Models\CollectionFollower;
use App\Models\CollectionPost;
use Database\Seeders\CollectionSeeder;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CollectionApiTest extends TestCase
{
    use DatabaseTransactions;

    private static int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['security.app_key.enabled' => false]);
        Cache::flush();
    }

    public function test_collection_creation_requires_authentication(): void
    {
        $this->postJson('/api/v1/collections', [
            'title' => 'Guest collection',
        ])->assertUnauthorized();
    }

    public function test_unauthenticated_collection_update_and_delete_return_401(): void
    {
        $collection = $this->makeCollection($this->makeUser());

        $this->patchJson('/api/v1/collections/'.$collection->slug, [
            'title' => 'Guest update',
        ])->assertUnauthorized();

        $this->deleteJson('/api/v1/collections/'.$collection->slug)
            ->assertUnauthorized();
    }

    public function test_owner_can_create_update_and_delete_a_collection(): void
    {
        $owner = $this->makeUser();
        $this->actingAs($owner, 'sanctum');

        $created = $this->postJson('/api/v1/collections', [
            'title' => 'Reading list',
            'description' => 'Posts to read later.',
            'visibility' => 'public',
            'status' => 'published',
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Reading list')
            ->assertJsonPath('data.visibility', 'public')
            ->assertJsonPath('data.status', 'published');

        $slug = $created->json('data.slug');

        $this->patchJson('/api/v1/collections/'.$slug, [
            'title' => 'Updated reading list',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Updated reading list');

        $this->deleteJson('/api/v1/collections/'.$slug)
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->assertSoftDeleted('collections', ['slug' => $slug]);
    }

    public function test_non_owner_cannot_update_or_delete_a_collection(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $collection = $this->makeCollection($owner, [
            'visibility' => 'public',
            'status' => 'published',
        ]);

        $this->actingAs($other, 'sanctum');

        $this->patchJson('/api/v1/collections/'.$collection->slug, [
            'title' => 'Not allowed',
        ])->assertForbidden();

        $this->deleteJson('/api/v1/collections/'.$collection->slug)
            ->assertForbidden();
    }

    public function test_owner_can_add_remove_and_reorder_posts_with_zero_based_positions(): void
    {
        $owner = $this->makeUser();
        $collection = $this->makeCollection($owner);
        $posts = collect([
            $this->makePost($owner),
            $this->makePost($owner),
            $this->makePost($owner),
        ]);

        $this->actingAs($owner, 'sanctum');

        $this->postJson('/api/v1/collections/'.$collection->slug.'/posts/'.$posts[0]->id)
            ->assertOk();
        $this->postJson('/api/v1/collections/'.$collection->slug.'/posts/'.$posts[1]->id)
            ->assertOk();
        $this->postJson('/api/v1/collections/'.$collection->slug.'/posts/'.$posts[2]->id, [
            'position' => 1,
            'note' => 'Second item',
        ])->assertOk();

        $this->assertSame(
            [$posts[0]->id, $posts[2]->id, $posts[1]->id],
            CollectionPost::query()->where('collection_id', $collection->id)->orderBy('position')->pluck('post_id')->all()
        );
        $this->assertSame([0, 1, 2], CollectionPost::query()->where('collection_id', $collection->id)->orderBy('position')->pluck('position')->all());

        $this->patchJson('/api/v1/collections/'.$collection->slug.'/posts/reorder', [
            'post_ids' => [$posts[1]->id, $posts[0]->id, $posts[2]->id],
        ])->assertOk();

        $this->assertSame(
            [$posts[1]->id, $posts[0]->id, $posts[2]->id],
            CollectionPost::query()->where('collection_id', $collection->id)->orderBy('position')->pluck('post_id')->all()
        );
        $this->assertSame([0, 1, 2], CollectionPost::query()->where('collection_id', $collection->id)->orderBy('position')->pluck('position')->all());

        $this->deleteJson('/api/v1/collections/'.$collection->slug.'/posts/'.$posts[0]->id)
            ->assertOk()
            ->assertJsonPath('data.posts_count', 2);

        $this->assertDatabaseMissing('collection_post', [
            'collection_id' => $collection->id,
            'post_id' => $posts[0]->id,
        ]);
        $this->assertSame([0, 1], CollectionPost::query()->where('collection_id', $collection->id)->orderBy('position')->pluck('position')->all());
    }

    public function test_non_owner_cannot_change_collection_posts(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $collection = $this->makeCollection($owner);
        $post = $this->makePost($owner);

        $this->actingAs($other, 'sanctum');

        $this->postJson('/api/v1/collections/'.$collection->slug.'/posts/'.$post->id)
            ->assertForbidden();
        $this->patchJson('/api/v1/collections/'.$collection->slug.'/posts/reorder', [
            'post_ids' => [$post->id],
        ])->assertForbidden();
    }

    public function test_public_collections_can_be_read_anonymously_and_private_collections_are_owner_only(): void
    {
        $owner = $this->makeUser();
        $public = $this->makeCollection($owner, [
            'visibility' => 'public',
            'status' => 'published',
        ]);
        $private = $this->makeCollection($owner, [
            'title' => 'Private collection',
            'visibility' => 'private',
            'status' => 'published',
        ]);

        $this->getJson('/api/v1/collections/'.$public->slug)
            ->assertOk()
            ->assertJsonPath('data.slug', $public->slug);

        $this->getJson('/api/v1/collections/'.$private->slug)
            ->assertNotFound();

        $this->actingAs($this->makeUser(), 'sanctum');
        $this->getJson('/api/v1/collections/'.$private->slug)
            ->assertNotFound();

        $this->actingAs($owner, 'sanctum');
        $this->getJson('/api/v1/collections/'.$private->slug)
            ->assertOk()
            ->assertJsonPath('data.slug', $private->slug);
    }

    public function test_paid_collections_are_visible_to_the_owner_and_followers_only(): void
    {
        $owner = $this->makeUser();
        $follower = $this->makeUser();
        $outsider = $this->makeUser();
        $collection = $this->makeCollection($owner, [
            'visibility' => 'paid',
            'status' => 'published',
        ]);
        CollectionFollower::create([
            'collection_id' => $collection->id,
            'user_id' => $follower->id,
        ]);

        $this->getJson('/api/v1/collections/'.$collection->slug)
            ->assertNotFound();

        $this->actingAs($owner, 'sanctum');
        $this->getJson('/api/v1/collections/'.$collection->slug)
            ->assertOk()
            ->assertJsonPath('data.visibility', 'paid');

        $this->actingAs($follower, 'sanctum');
        $this->getJson('/api/v1/collections/'.$collection->slug)
            ->assertOk()
            ->assertJsonPath('data.visibility', 'paid');

        $this->actingAs($outsider, 'sanctum');
        $this->getJson('/api/v1/collections/'.$collection->slug)
            ->assertNotFound();
    }

    public function test_follow_and_unfollow_are_idempotent_and_keep_the_counter_in_sync(): void
    {
        $owner = $this->makeUser();
        $follower = $this->makeUser();
        $collection = $this->makeCollection($owner, [
            'visibility' => 'public',
            'status' => 'published',
        ]);

        $this->actingAs($follower, 'sanctum');

        $this->postJson('/api/v1/collections/'.$collection->slug.'/follow')
            ->assertOk()
            ->assertJsonPath('data.followers_count', 1)
            ->assertJsonPath('data.is_following', true);
        $this->postJson('/api/v1/collections/'.$collection->slug.'/follow')
            ->assertOk()
            ->assertJsonPath('data.followers_count', 1)
            ->assertJsonPath('data.is_following', true);

        $this->assertSame(1, CollectionFollower::query()->where('collection_id', $collection->id)->count());

        $this->deleteJson('/api/v1/collections/'.$collection->slug.'/follow')
            ->assertOk()
            ->assertJsonPath('data.followers_count', 0)
            ->assertJsonPath('data.is_following', false);
        $this->deleteJson('/api/v1/collections/'.$collection->slug.'/follow')
            ->assertOk()
            ->assertJsonPath('data.followers_count', 0)
            ->assertJsonPath('data.is_following', false);
    }

    public function test_owner_collection_list_filters_visibility_and_supports_pagination(): void
    {
        $owner = $this->makeUser();
        $this->makeCollection($owner, ['title' => 'Public one', 'visibility' => 'public', 'status' => 'published']);
        $this->makeCollection($owner, ['title' => 'Private one', 'visibility' => 'private', 'status' => 'published']);
        $this->makeCollection($owner, ['title' => 'Public two', 'visibility' => 'public', 'status' => 'published']);

        $response = $this->getJson('/api/v1/users/'.$owner->username.'/collections?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.has_more', true);

        $this->assertCount(1, $response->json('data'));
        $this->assertNotSame('Private one', $response->json('data.0.title'));

        $this->getJson('/api/v1/users/'.$owner->username.'/collections?per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_collection_feed_only_contains_followed_published_collections_and_supports_pagination(): void
    {
        $owner = $this->makeUser();
        $viewer = $this->makeUser();
        $followed = $this->makeCollection($owner, ['title' => 'Followed', 'visibility' => 'public', 'status' => 'published']);
        $this->makeCollection($owner, ['title' => 'Not followed', 'visibility' => 'public', 'status' => 'published']);
        $this->makeCollection($owner, ['title' => 'Draft', 'visibility' => 'public', 'status' => 'draft']);
        CollectionFollower::create(['collection_id' => $followed->id, 'user_id' => $viewer->id]);

        $this->actingAs($viewer, 'sanctum');
        $response = $this->getJson('/api/v1/collections/feed?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.has_more', false);

        $this->assertSame(['Followed'], collect($response->json('data'))->pluck('title')->all());
    }

    public function test_collection_seeder_is_public_and_idempotent(): void
    {
        $firstOwner = $this->makeUser();
        $secondOwner = $this->makeUser();
        $this->makePost($firstOwner);
        $this->makePost($secondOwner);

        $seeder = new CollectionSeeder();
        $seeder->run();

        $firstCollections = Collection::query()->where('user_id', $firstOwner->id)->get();
        $secondCollections = Collection::query()->where('user_id', $secondOwner->id)->get();
        $this->assertCount(3, $firstCollections);
        $this->assertCount(3, $secondCollections);
        $this->assertTrue($firstCollections->every(fn (Collection $collection) => $collection->visibility->value === 'public' && $collection->status->value === 'published'));
        $this->assertTrue($secondCollections->every(fn (Collection $collection) => $collection->visibility->value === 'public' && $collection->status->value === 'published'));
        $firstPostCount = CollectionPost::query()->whereIn('collection_id', $firstCollections->pluck('id'))->count();
        $secondPostCount = CollectionPost::query()->whereIn('collection_id', $secondCollections->pluck('id'))->count();
        $this->assertGreaterThan(0, $firstPostCount);
        $this->assertGreaterThan(0, $secondPostCount);

        $seeder->run();

        $this->assertSame(3, Collection::query()->where('user_id', $firstOwner->id)->count());
        $this->assertSame(3, Collection::query()->where('user_id', $secondOwner->id)->count());
        $this->assertSame($firstPostCount, CollectionPost::query()->whereIn('collection_id', Collection::query()->where('user_id', $firstOwner->id)->pluck('id'))->count());
        $this->assertSame($secondPostCount, CollectionPost::query()->whereIn('collection_id', Collection::query()->where('user_id', $secondOwner->id)->pluck('id'))->count());
    }

    public function test_collection_endpoints_return_422_for_invalid_payloads(): void
    {
        $owner = $this->makeUser();
        $collection = $this->makeCollection($owner);
        $post = $this->makePost($owner);
        $this->actingAs($owner, 'sanctum');

        $this->postJson('/api/v1/collections', [
            'title' => '',
            'visibility' => 'invalid',
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['title', 'visibility']]);

        $this->postJson('/api/v1/collections/'.$collection->slug.'/posts/'.$post->id, [
            'position' => -1,
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['position']]);

        $this->patchJson('/api/v1/collections/'.$collection->slug.'/posts/reorder', [
            'post_ids' => [$post->id, $post->id],
        ])->assertStatus(422)
            ->assertJsonStructure(['errors' => ['post_ids.1']]);
    }

    public function test_publish_appends_to_owned_collections_once_and_returns_references(): void
    {
        $owner = $this->makeUser();
        $first = $this->makeCollection($owner);
        $second = $this->makeCollection($owner);
        $existing = $this->makePost($owner);
        $first->posts()->attach($existing->id, ['position' => 0]);
        $this->actingAs($owner, 'sanctum');
        Event::fake([PostCreatedEvent::class]);

        $response = $this->postJson('/api/post/editor/create', [
            'content' => 'A new entry for my collections.',
            'collections' => [$first->id, $second->id, $first->id],
        ])->assertOk()->assertJsonCount(2, 'data.collections')
            ->assertJsonPath('data.collections.0', [
                'id' => $first->id, 'title' => $first->title, 'slug' => $first->slug, 'visibility' => 'private',
            ]);

        $postId = $response->json('data.id');
        $this->assertDatabaseHas('collection_post', ['collection_id' => $first->id, 'post_id' => $postId, 'position' => 1]);
        $this->assertDatabaseHas('collection_post', ['collection_id' => $second->id, 'post_id' => $postId, 'position' => 0]);
        $this->assertSame(2, $first->refresh()->posts_count);
        $this->assertSame(1, $second->refresh()->posts_count);
    }

    public function test_edit_replaces_owned_memberships_and_compacts_positions(): void
    {
        $owner = $this->makeUser();
        $post = $this->makePost($owner);
        $next = $this->makePost($owner);
        $collection = $this->makeCollection($owner);
        $other = $this->makeCollection($this->makeUser(), ['visibility' => 'public', 'status' => 'published']);
        $collection->posts()->attach([$post->id => ['position' => 0], $next->id => ['position' => 1]]);
        $other->posts()->attach($post->id, ['position' => 0]);
        $this->actingAs($owner, 'sanctum');

        $this->patchJson('/api/post/editor/'.$post->id, [])->assertOk()->assertJsonCount(2, 'data.collections');
        $this->patchJson('/api/post/editor/'.$post->id, ['collections' => []])
            ->assertOk()->assertJsonCount(1, 'data.collections')->assertJsonPath('data.collections.0.id', $other->id);

        $this->assertDatabaseHas('collection_post', ['collection_id' => $collection->id, 'post_id' => $next->id, 'position' => 0]);
        $this->assertDatabaseMissing('collection_post', ['collection_id' => $collection->id, 'post_id' => $post->id]);
        $this->assertSame(1, $collection->refresh()->posts_count);
    }

    public function test_publish_and_edit_reject_foreign_collection_ids_and_limit_the_array(): void
    {
        $owner = $this->makeUser();
        $post = $this->makePost($owner);
        $other = $this->makeCollection($this->makeUser());
        $this->actingAs($owner, 'sanctum');

        $this->postJson('/api/post/editor/create', ['content' => 'Do not publish this.', 'collections' => [$other->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('collections.0');
        $this->patchJson('/api/post/editor/'.$post->id, ['collections' => [$other->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('collections.0');
        $this->patchJson('/api/post/editor/'.$post->id, ['collections' => array_fill(0, 11, $other->id)])
            ->assertUnprocessable()->assertJsonValidationErrors('collections');
        $this->assertDatabaseMissing('posts', ['user_id' => $owner->id, 'content' => 'Do not publish this.']);
        $this->assertDatabaseMissing('collection_post', ['collection_id' => $other->id, 'post_id' => $post->id]);
    }

    public function test_post_references_exclude_collections_the_viewer_cannot_discover(): void
    {
        $owner = $this->makeUser();
        $post = $this->makePost($owner);
        $public = $this->makeCollection($owner, ['visibility' => 'public', 'status' => 'published']);
        $private = $this->makeCollection($owner);
        $unlisted = $this->makeCollection($owner, ['visibility' => 'unlisted', 'status' => 'published']);
        $post->collections()->attach([$public->id, $private->id, $unlisted->id], ['position' => 0]);

        $this->actingAs($this->makeUser(), 'sanctum');
        $this->getJson('/api/timeline/post/'.$post->hash_id)->assertOk()
            ->assertJsonCount(1, 'data.post.collections')->assertJsonPath('data.post.collections.0.id', $public->id);
        $this->actingAs($owner, 'sanctum');
        $this->getJson('/api/timeline/post/'.$post->hash_id)->assertOk()->assertJsonCount(3, 'data.post.collections');
    }

    public function test_collection_reader_uses_visible_post_order_across_pages(): void
    {
        $owner = $this->makeUser();
        $collection = $this->makeCollection($owner, ['visibility' => 'public', 'status' => 'published']);
        $private = $this->makeCollection($owner);
        $first = $this->makePost($owner);
        $hidden = $this->makePost($owner);
        $hidden->update(['content_rating' => 'nsfw']);
        $last = $this->makePost($owner);
        $collection->posts()->attach([$last->id => ['position' => 2], $hidden->id => ['position' => 1], $first->id => ['position' => 0]]);
        $private->posts()->attach($last->id, ['position' => 0]);
        $url = '/api/v1/collections/'.$collection->slug;

        $this->getJson($url.'?per_page=1')->assertOk()->assertJsonPath('data.posts.0.id', $first->id);
        $this->getJson($url.'?per_page=1&page=2')->assertOk()->assertJsonPath('data.posts.0.position', 2);
        $this->getJson($url.'/reader/'.$last->hash_id)->assertOk()
            ->assertJsonPath('data.post.id', $last->id)->assertJsonPath('data.number', 2)
            ->assertJsonPath('data.total', 2)->assertJsonPath('data.previous', $first->hash_id)->assertJsonPath('data.next', null);
        $this->getJson($url.'/reader/'.$hidden->hash_id)->assertNotFound();
        $this->getJson('/api/v1/collections/'.$private->slug.'/reader/'.$last->hash_id)->assertNotFound();
    }

    private function makeUser(array $overrides = []): User
    {
        self::$sequence++;
        $suffix = self::$sequence.'_'.substr(uniqid(), -6);

        return User::create(array_merge([
            'first_name' => 'Collection',
            'last_name' => 'Tester',
            'username' => 'collection_'.$suffix,
            'email' => 'collection_'.$suffix.'@example.com',
            'password' => bcrypt('secret-password'),
            'status' => 'active',
            'last_active' => now(),
            'tips' => [],
            'created_at' => now()->subDays(30),
        ], $overrides));
    }

    private function makePost(User $owner): Post
    {
        return Post::create([
            'user_id' => $owner->id,
            'title' => 'Collection test post',
            'content' => 'Collection test content.',
            'status' => 'active',
            'type' => 'text',
            'text_language' => 'en',
        ]);
    }

    private function makeCollection(User $owner, array $overrides = []): Collection
    {
        $collection = new Collection(array_merge([
            'title' => 'Collection '.self::$sequence.' '.uniqid(),
            'description' => 'Collection test description.',
            'visibility' => 'private',
            'status' => 'draft',
        ], $overrides));
        $collection->user_id = $owner->id;
        $collection->save();

        return $collection;
    }
}
