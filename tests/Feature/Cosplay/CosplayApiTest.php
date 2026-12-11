<?php

namespace Tests\Feature\Cosplay;

use App\Events\User\Timeline\PostCreatedEvent;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Jobs\User\Translation\PreparePostTranslations;
use App\MediaApi\Giphy\Giphy;
use App\Models\Block;
use App\Models\Character;
use App\Models\Media;
use App\Models\Post;
use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\TestCase;

class CosplayApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Event::fake([PostCreatedEvent::class]);
        Queue::fake([PreparePostTranslations::class]);
    }

    public function test_post_and_catalog_flow(): void
    {
        $suffix = Str::lower(Str::random(12));
        $series = Series::create(['name' => "Smoke series $suffix", 'aliases' => ["原作 $suffix"]]);
        $other = Series::create(['name' => "Other series $suffix"]);
        $character = $series->characters()->create(['name' => "Smoke character $suffix", 'aliases' => ["测试角色 $suffix"]]);
        $slug = $character->slug;
        $this->getJson('/api/v1/series?q='.rawurlencode("原作 $suffix"))->assertOk()->assertJsonPath('data.0.id', $series->id);
        $this->getJson('/api/v1/characters?q='.rawurlencode("测试角色 $suffix"))->assertOk()->assertJsonPath('data.0.id', $character->id);
        $this->getJson('/api/v1/characters/'.$slug)->assertOk()->assertJsonPath('data.is_following', false);
        $this->postJson('/api/v1/characters/'.$slug.'/follow')->assertUnauthorized();
        $author = $this->makeUser();
        $this->actingAs($author, 'sanctum');
        $this->postJson('/api/v1/admin/series', ['name' => 'Denied'])->assertForbidden();
        $this->postJson('/api/v1/characters/'.$slug.'/follow')->assertOk()->assertJsonPath('data.followers_count', 1);
        $this->postJson('/api/v1/characters/'.$slug.'/follow')->assertOk()->assertJsonPath('data.followers_count', 1);
        $this->getJson('/api/v1/characters/'.$slug)->assertOk()->assertJsonPath('data.is_following', true);
        $this->deleteJson('/api/v1/characters/'.$slug.'/follow')->assertOk()->assertJsonPath('data.followers_count', 0);
        $this->deleteJson('/api/v1/characters/'.$slug.'/follow')->assertOk()->assertJsonPath('data.is_following', false);

        $legacy = $this->postJson('/api/post/editor/create', ['content' => 'Legacy post '.$suffix])
            ->assertOk()->assertJsonMissingPath('data.relations.cosplay_work');
        $this->assertDatabaseMissing('cosplay_works', ['post_id' => $legacy->json('data.id')]);
        $this->postJson('/api/post/editor/create', ['content' => 'Mismatched cosplay '.$suffix, 'cosplay' => [
            'character_id' => $character->id, 'series_id' => $other->id,
        ]])->assertUnprocessable()->assertJsonValidationErrors('cosplay.series_id');
        $this->assertDatabaseMissing('posts', ['content' => 'Mismatched cosplay '.$suffix]);
        $this->assertSame(1, (int) $author->refresh()->publications_count);
        $this->postJson('/api/post/editor/create', ['content' => 'Invalid credits '.$suffix, 'cosplay' => [
            'credits' => [['role' => 'photographer']],
        ]])->assertUnprocessable()->assertJsonValidationErrors('cosplay.credits.0.name');
        $this->postJson('/api/post/editor/create', ['content' => 'Second invalid credits '.$suffix, 'cosplay' => [
            'credits' => [['role' => 'invalid', 'name' => 'Tester']],
        ]])->assertUnprocessable()->assertJsonValidationErrors('cosplay.credits.0.role');
        $published = $this->postJson('/api/post/editor/create', ['content' => 'Cosplay post '.$suffix, 'cosplay' => [
            'character_id' => $character->id, 'event_name' => 'Expo', 'shooting_date' => '2026-12-12',
            'credits' => [['role' => 'photographer', 'user_id' => $author->id]],
        ]])->assertOk()->assertJsonPath('data.relations.cosplay_work.series_id', $series->id);
        $id = $published->json('data.id');
        $path = '/api/post/editor/'.$id;
        $this->patchJson($path, ['content' => 'Edited cosplay '.$suffix])->assertOk()
            ->assertJsonPath('data.relations.cosplay_work.event_name', 'Expo');
        $this->patchJson($path, ['cosplay' => ['location' => 'Studio']])->assertOk()
            ->assertJsonPath('data.relations.cosplay_work.event_name', 'Expo')->assertJsonPath('data.relations.cosplay_work.location', 'Studio');
        $this->getJson('/api/v1/characters/'.$slug.'/works?per_page=1')->assertOk()
            ->assertJsonPath('data.0.post.content', 'Edited cosplay '.$suffix)->assertJsonPath('meta.per_page', 1);
        $this->getJson('/api/v1/series/'.$series->slug.'/works')->assertOk()->assertJsonPath('data.0.post_id', $id);
        $this->actingAs($this->makeUser(), 'sanctum');
        $this->patchJson($path, ['cosplay' => null])->assertForbidden();
        $this->actingAs($author, 'sanctum');
        $this->patchJson($path, ['cosplay' => null])->assertOk()->assertJsonMissingPath('data.relations.cosplay_work');
        $this->assertDatabaseMissing('cosplay_works', ['post_id' => $id]);
    }

    public function test_merges_invalidate_cached_details_and_transfer_relationships(): void
    {
        $suffix = Str::lower(Str::random(12));
        $admin = $this->makeUser('moderator');
        $this->actingAs($admin, 'sanctum');
        $source = $this->postJson('/api/v1/admin/series', ['name' => "Merge series $suffix", 'aliases' => ['原作']])
            ->assertCreated()->json('data');
        $target = $this->postJson('/api/v1/admin/series', ['name' => "Merge series $suffix"])
            ->assertCreated()->assertJsonPath('data.slug', $source['slug'].'-2')->json('data');
        $character = $this->postJson('/api/v1/admin/characters', [
            'name' => "Source character $suffix", 'series_id' => $source['id'], 'aliases' => ['来源'],
        ])->assertCreated()->json('data');
        $targetCharacter = $this->postJson('/api/v1/admin/characters', [
            'name' => "Target character $suffix", 'series_id' => $target['id'],
        ])->assertCreated()->json('data');
        $post = Post::create(['user_id' => $admin->id, 'type' => 'text', 'status' => 'active', 'content' => 'Merge smoke test']);
        $post->cosplayWork()->create(['character_id' => $character['id'], 'series_id' => $source['id']]);
        $this->getJson('/api/v1/series/'.$source['slug'])->assertOk();
        $this->getJson('/api/v1/series/'.$target['slug'])->assertOk();
        $this->getJson('/api/v1/characters/'.$character['slug'])->assertOk()->assertJsonPath('data.series_id', $source['id']);
        $this->assertTrue(Cache::has(Character::detailCacheKey($character['slug'])));
        $this->postJson('/api/v1/admin/series/'.$source['id'].'/merge', ['target_id' => $target['id']])->assertOk();
        $this->assertSoftDeleted('series', ['id' => $source['id']]);
        $this->getJson('/api/v1/series/'.$source['slug'])->assertNotFound();
        $this->getJson('/api/v1/series/'.$target['slug'])->assertOk()->assertJsonPath('data.aliases.0', '原作');
        $this->getJson('/api/v1/characters/'.$character['slug'])->assertOk()->assertJsonPath('data.series_id', $target['id']);
        $this->assertSame($target['id'], $post->cosplayWork()->first()->series_id);

        $this->postJson('/api/v1/characters/'.$character['slug'].'/follow')->assertOk();
        $this->postJson('/api/v1/characters/'.$targetCharacter['slug'].'/follow')->assertOk();
        $this->postJson('/api/v1/admin/characters/'.$character['id'].'/merge', ['target_id' => $targetCharacter['id']])
            ->assertOk()->assertJsonPath('data.followers_count', 1)->assertJsonPath('data.aliases.0', '来源');
        $this->getJson('/api/v1/characters/'.$character['slug'])->assertNotFound();
        $this->assertSame($targetCharacter['id'], $post->cosplayWork()->first()->character_id);
        $this->getJson('/api/v1/characters/'.$targetCharacter['slug'])->assertOk();
        $updated = $this->patchJson('/api/v1/admin/characters/'.$targetCharacter['id'], ['slug' => $character['slug'], 'aliases' => []])
            ->assertOk()->assertJsonPath('data.slug', $character['slug'].'-2')->assertJsonPath('data.aliases', [])->json('data');
        $this->getJson('/api/v1/characters/'.$targetCharacter['slug'])->assertNotFound();
        $this->getJson('/api/v1/characters/'.$updated['slug'])->assertOk();
    }

    public function test_work_pages_paginate_visible_posts_and_respect_blocks(): void
    {
        $author = $this->makeUser();
        $blockedAuthor = $this->makeUser();
        $character = Character::create(['name' => 'Visibility '.Str::random(12)]);
        $works = collect();
        foreach (['active', 'active', 'draft', 'deleted', 'processing_video'] as $status) {
            $post = Post::create([
                'user_id' => $author->id, 'content' => 'Visibility test', 'type' => 'text', 'status' => $status,
            ]);
            $works->push($post->cosplayWork()->create(['character_id' => $character->id]));
        }
        $sensitive = Post::create([
            'user_id' => $author->id, 'content' => 'Sensitive test', 'type' => 'text', 'status' => 'active', 'is_sensitive' => true,
        ]);
        $sensitive->cosplayWork()->create(['character_id' => $character->id]);
        $blocked = Post::create([
            'user_id' => $blockedAuthor->id, 'content' => 'Blocked test', 'type' => 'text', 'status' => 'active',
        ]);
        $blockedWork = $blocked->cosplayWork()->create(['character_id' => $character->id]);
        $uri = '/api/v1/characters/'.$character->slug.'/works?per_page=1';
        $this->getJson($uri)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.has_more', true)
            ->assertJsonPath('data.0.id', $blockedWork->id);
        $this->getJson($uri.'&page=2')->assertOk()->assertJsonPath('data.0.id', $works[1]->id);
        $this->getJson($uri.'&page=3')->assertOk()->assertJsonPath('data.0.id', $works[0]->id)->assertJsonPath('meta.has_more', false);
        $viewer = $this->makeUser();
        Block::create(['blocker_id' => $viewer->id, 'blocked_id' => $blockedAuthor->id]);
        $this->actingAs($viewer, 'sanctum');
        $data = $this->getJson('/api/v1/characters/'.$character->slug.'/works')->assertOk()->json('data');
        $this->assertCount(3, $data);
        $this->assertNotContains($blockedWork->id, array_column($data, 'id'));
        Block::where('blocker_id', $viewer->id)->delete();
        Block::create(['blocker_id' => $blockedAuthor->id, 'blocked_id' => $viewer->id]);
        $this->getJson('/api/v1/characters/'.$character->slug.'/works')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson($uri.'&per_page=51')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_failed_publication_rolls_back_draft_poll_quote_and_counter_changes(): void
    {
        $author = $this->makeUser();
        $draft = Post::create(['user_id' => $author->id, 'type' => 'poll', 'status' => 'draft', 'content' => 'Original draft']);
        $poll = $draft->poll()->create([
            'choices' => [['choice_text' => 'Original A'], ['choice_text' => 'Original B']],
            'votes' => [],
            'metadata' => [],
        ]);
        $quote = Post::create(['user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => 'Quoted post']);
        $series = Series::create(['name' => 'Original '.Str::random(12)]);
        $otherSeries = Series::create(['name' => 'Conflict '.Str::random(12)]);
        $character = $series->characters()->create(['name' => 'Poll character '.Str::random(12)]);
        $this->actingAs($author, 'sanctum');
        $this->postJson('/api/post/editor/create', [
            'content' => 'Updated poll', 'quoted_post_id' => $quote->id,
            'poll_options' => [['choice_text' => 'Updated A'], ['choice_text' => 'Updated B']],
            'cosplay' => ['character_id' => $character->id, 'series_id' => $otherSeries->id],
        ])->assertUnprocessable();
        $this->assertSame('draft', $draft->refresh()->status->value);
        $this->assertSame('Original draft', $draft->content);
        $this->assertSame('Original A', $poll->refresh()->choices[0]['choice_text']);
        $this->assertSame(0, $quote->refresh()->quotes_count);
        $this->assertSame(0, $author->refresh()->publications_count);
        $this->assertDatabaseMissing('cosplay_works', ['post_id' => $draft->id]);
        Event::assertNotDispatched(PostCreatedEvent::class);
        $this->postJson('/api/post/editor/create', [
            'content' => 'Published poll', 'quoted_post_id' => $quote->id,
            'poll_options' => [['choice_text' => 'Published A'], ['choice_text' => 'Published B']],
            'cosplay' => ['character_id' => $character->id],
        ])->assertOk()->assertJsonPath('data.id', $draft->id)
            ->assertJsonPath('data.relations.cosplay_work.series_id', $series->id);
        $this->assertSame('active', $draft->refresh()->status->value);
        $this->assertSame('Published A', $poll->refresh()->choices[0]['choice_text']);
        $this->assertSame(1, $quote->refresh()->quotes_count);
        $this->assertSame(1, $author->refresh()->publications_count);
        Event::assertDispatchedTimes(PostCreatedEvent::class, 1);
    }

    public function test_status_changes_and_soft_deletion_invalidate_cached_entries(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin, 'sanctum');
        $character = Character::create(['name' => 'Status '.Str::random(12)]);
        $uri = '/api/v1/characters/'.$character->slug;
        $this->getJson($uri)->assertOk();
        $this->patchJson('/api/v1/admin/characters/'.$character->id, ['status' => 'inactive'])->assertOk();
        $this->getJson($uri)->assertNotFound();
        $this->postJson($uri.'/follow')->assertNotFound();
        $this->patchJson('/api/v1/admin/characters/'.$character->id, ['status' => 'active'])->assertOk();
        $this->getJson($uri)->assertOk();
        $character->delete();
        $this->getJson($uri)->assertNotFound();
        $this->postJson('/api/post/editor/create', [
            'content' => 'Deleted character', 'cosplay' => ['character_id' => $character->id],
        ])->assertUnprocessable()->assertJsonValidationErrors('cosplay.character_id');
        $this->getJson('/api/v1/credit-roles')->assertOk()->assertJsonCount(6, 'data')
            ->assertJsonPath('data.0.key', 'photographer')->assertJsonPath('data.5.key', 'assistant');
    }

    public function test_cover_references_are_validated_and_rechecked_after_caching(): void
    {
        $admin = $this->makeUser('admin');
        $post = Post::create([
            'user_id' => $admin->id,
            'content' => 'Cover image source',
            'status' => 'active',
            'type' => 'image',
        ]);
        $image = Media::withoutEvents(fn () => $post->media()->create([
            'source_path' => 'https://example.com/cosplay-cover.jpg',
            'disk' => Giphy::getDisk(),
            'type' => 'image',
            'status' => 'processed',
            'visibility' => 'visible',
        ]));
        $this->actingAs($admin, 'sanctum');
        $series = $this->postJson('/api/v1/admin/series', [
            'name' => 'Cover test '.Str::random(12),
            'cover_media_id' => $image->id,
        ])->assertCreated()->assertJsonPath('data.cover.id', $image->id)->json('data');
        $character = $this->postJson('/api/v1/admin/characters', [
            'name' => 'Avatar test '.Str::random(12),
            'avatar_media_id' => $image->id,
        ])->assertCreated()->assertJsonPath('data.avatar.id', $image->id)->json('data');
        $seriesUri = '/api/v1/series/'.$series['slug'];
        $characterUri = '/api/v1/characters/'.$character['slug'];
        $this->getJson($seriesUri)->assertOk()->assertJsonPath('data.cover.id', $image->id);
        $this->getJson($characterUri)->assertOk()->assertJsonPath('data.avatar.id', $image->id);
        $image->update(['visibility' => 'hidden']);
        $this->getJson($seriesUri)->assertOk()->assertJsonPath('data.cover', null);
        $this->getJson($characterUri)->assertOk()->assertJsonPath('data.avatar', null);
        $this->patchJson('/api/v1/admin/series/'.$series['id'], ['cover_media_id' => $image->id])
            ->assertUnprocessable()->assertJsonValidationErrors('cover_media_id');
    }

    private function makeUser(string $role = 'user'): User
    {
        $suffix = Str::lower(Str::random(12));

        return User::create([
            'first_name' => 'Cosplay', 'last_name' => 'Tester', 'username' => 'p02_'.$suffix,
            'email' => 'p02_'.$suffix.'@example.com', 'password' => bcrypt('test-password'),
            'status' => 'active', 'role' => $role, 'tips' => [], 'created_at' => now()->subDays(30),
        ]);
    }
}
