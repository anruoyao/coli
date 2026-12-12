<?php

namespace Tests\Feature\Tags;

use App\Constants\Notifications;
use App\Enums\Post\PostStatus;
use App\Enums\Tag\TagStatus;
use App\Events\User\Tag\TaggedPostPublished;
use App\Events\User\Timeline\PostCreatedEvent;
use App\Http\Middleware\UserOnlineMiddleware;
use App\Jobs\User\Translation\PreparePostTranslations;
use App\Listeners\User\Tag\NotifyTagFollowers;
use App\Models\AdminConfigChangeLog;
use App\Models\Block;
use App\Models\Post;
use App\Models\Tag;
use App\Models\TagFollow;
use App\Models\User;
use App\Notifications\User\Tag\TagPostPublishedNotification;
use App\Services\Tag\TagParser;
use App\Services\Tag\TagService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TagsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('mariawk_cn', DB::connection()->getDatabaseName());
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        $this->withoutVite();
        Event::fake([PostCreatedEvent::class, TaggedPostPublished::class]);
        Queue::fake([PreparePostTranslations::class]);
        cache()->forever('frontend_build_number', 'tags-test');
    }

    public function test_parser_normalizes_fullwidth_case_symbols_and_duplicates(): void
    {
        $parser = app(TagParser::class);
        $this->assertSame(['中文', 'cos_123', '123', '_'], $parser->extract(
            '#中文 ＃ＣＯＳ＿１２３ #Cos_123 #中文 #123 #_ word#ignored'
        ));
        $this->assertSame('cos中文_123', $parser->normalizeName(' ＃ＣＯＳ-中文！＿１２３ '));
        $this->assertSame([str_repeat('中', 30)], $parser->extract('#'.str_repeat('中', 30)));
        $this->assertSame([], $parser->extract('#'.str_repeat('中', 31)));
        $this->assertSame([], $parser->extract('no hashtags # #😀'));
        $this->assertSame($parser->slug('COS'), $parser->slug('ＣＯＳ'));
        $this->assertNotSame($parser->slug('_'), $parser->slug('__'));
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $parser->slug('中文'));
        $this->assertCount(10, $parser->extract(implode(' ', array_map(fn ($n) => '#t'.$n, range(1, 10)))));
    }

    public function test_parser_rejects_more_than_ten_unique_tags(): void
    {
        $this->expectException(ValidationException::class);
        app(TagParser::class)->extract(implode(' ', array_map(fn ($n) => '#t'.$n, range(1, 11))));
    }

    public function test_publication_edit_delete_and_failed_edits_keep_exact_counts(): void
    {
        $author = $this->user();
        $prefix = 't'.Str::lower(Str::random(8));
        $first = $prefix.'first';
        $second = $prefix.'second';
        $third = $prefix.'third';
        $this->actingAs($author, 'sanctum');
        $result = $this->postJson('/api/post/editor/create', ['content' => "Hello #$first #$second #".strtoupper($first)])
            ->assertOk()->assertJsonCount(2, 'data.relations.tags');
        $id = $result->json('data.id');
        $firstTag = Tag::where('name', $first)->firstOrFail();
        $secondTag = Tag::where('name', $second)->firstOrFail();
        $this->assertSame(1, $firstTag->posts_count);
        $this->assertSame(1, $secondTag->posts_count);
        $this->assertSame(2, DB::table('post_tag')->where('post_id', $id)->count());

        $this->patchJson('/api/post/editor/'.$id, ['content' => "Edited #$second #$third"])
            ->assertOk()->assertJsonCount(2, 'data.relations.tags');
        $this->assertSame(0, $firstTag->refresh()->posts_count);
        $this->assertSame(1, $secondTag->refresh()->posts_count);
        $thirdTag = Tag::where('name', $third)->firstOrFail();
        $this->assertSame(1, $thirdTag->posts_count);
        app(TagService::class)->syncPost(Post::findOrFail($id));
        $this->assertSame(1, $thirdTag->refresh()->posts_count);

        $tooMany = implode(' ', array_map(fn ($n) => '#'.$prefix.$n, range(1, 11)));
        $this->patchJson('/api/post/editor/'.$id, ['content' => $tooMany])
            ->assertUnprocessable()->assertJsonPath('status', 'error')->assertJsonValidationErrors('content');
        $this->assertSame("Edited #$second #$third", Post::findOrFail($id)->content);
        $this->assertSame(1, $thirdTag->refresh()->posts_count);
        $this->deleteJson('/api/timeline/post/delete', ['id' => $id])->assertOk();
        $this->assertSame(0, $secondTag->refresh()->posts_count);
        $this->assertSame(0, $thirdTag->refresh()->posts_count);
        $this->assertDatabaseMissing('post_tag', ['post_id' => $id]);
        $this->assertSame(0, $author->refresh()->publications_count);
        $this->postJson('/api/post/editor/create', ['content' => $tooMany])
            ->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->assertSame(0, $author->refresh()->publications_count);
    }

    public function test_existing_posts_are_indexed_idempotently_without_notifications(): void
    {
        $author = $this->user();
        $prefix = 'legacy'.Str::lower(Str::random(6));
        $content = implode(' ', array_map(fn ($n) => '#'.$prefix.$n, range(1, 11)));
        $id = DB::table('posts')->insertGetId([
            'user_id' => $author->id, 'type' => 'text', 'status' => 'active', 'content' => $content,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $post = Post::findOrFail($id);
        app(TagService::class)->syncPost($post, enforceLimit: false);
        app(TagService::class)->syncPost($post, enforceLimit: false);
        $this->assertSame(10, $post->tags()->count());
        $this->assertSame(10, (int) $post->tags()->sum('posts_count'));
        Event::assertNotDispatched(TaggedPostPublished::class);
    }

    public function test_status_transitions_and_reused_models_do_not_repeat_publication_events(): void
    {
        $author = $this->user();
        $name = 'lifecycle'.Str::lower(Str::random(8));
        $post = $this->makePost($author, "#$name", ['status' => 'draft']);
        $this->assertDatabaseMissing('tags', ['name' => $name]);
        $post->update(['status' => PostStatus::PROCESSING_VIDEO]);
        $tag = Tag::where('name', $name)->firstOrFail();
        $this->assertSame(1, $tag->posts_count);
        Event::assertNotDispatched(TaggedPostPublished::class);
        $post->update(['status' => PostStatus::ACTIVE]);
        Event::assertDispatchedTimes(TaggedPostPublished::class, 1);
        $post->update(['views_count' => 1]);
        $post->update(['content' => "Edited #$name"]);
        Event::assertDispatchedTimes(TaggedPostPublished::class, 1);
        $this->assertSame(1, $tag->refresh()->posts_count);
        $post->update(['status' => PostStatus::DELETED]);
        $this->assertSame(0, $tag->refresh()->posts_count);
        $post->update(['status' => PostStatus::ACTIVE]);
        $this->assertSame(1, $tag->refresh()->posts_count);
        Event::assertDispatchedTimes(TaggedPostPublished::class, 1);
        $post->delete();
        $this->assertSame(0, $tag->refresh()->posts_count);
    }

    public function test_follow_and_unfollow_are_idempotent_and_banned_tags_are_hidden(): void
    {
        $tag = $this->tag();
        $uri = '/api/v1/tags/'.$tag->slug;
        $this->getJson($uri)->assertOk()->assertJsonPath('data.is_following', false);
        $this->postJson($uri.'/follow')->assertUnauthorized()->assertJsonPath('status', 'error');
        $this->getJson('/api/v1/me/tags')->assertUnauthorized();
        $this->actingAs($this->user(), 'sanctum');
        $this->postJson($uri.'/follow')->assertOk()->assertJsonPath('data.followers_count', 1);
        $this->postJson($uri.'/follow')->assertOk()->assertJsonPath('data.followers_count', 1);
        $this->getJson('/api/v1/me/tags')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $tag->id);
        $this->getJson($uri)->assertOk()->assertJsonPath('data.is_following', true);
        $tag->update(['status' => TagStatus::BANNED]);
        $this->getJson($uri)->assertNotFound()->assertJsonPath('status', 'error');
        $this->getJson($uri.'/posts')->assertNotFound();
        $this->postJson($uri.'/follow')->assertNotFound();
        $this->getJson('/api/v1/me/tags')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/tags/search?q='.$tag->name)->assertOk()->assertJsonCount(0, 'data');
        $this->deleteJson($uri.'/follow')->assertOk()->assertJsonPath('data.followers_count', 0);
        $this->deleteJson($uri.'/follow')->assertOk()->assertJsonPath('data.followers_count', 0);
    }

    public function test_tag_posts_visibility_sorting_and_pagination(): void
    {
        $tag = $this->tag();
        $author = $this->user();
        $blockedAuthor = $this->user();
        $bannedAuthor = $this->user();
        $old = $this->makePost($author, '#'.$tag->name, ['comments_count' => 12, 'created_at' => now()->subDays(2)]);
        $latest = $this->makePost($author, '#'.$tag->name);
        $sensitive = $this->makePost($author, '#'.$tag->name, ['is_sensitive' => true]);
        $blocked = $this->makePost($blockedAuthor, '#'.$tag->name);
        $hidden = $this->makePost($bannedAuthor, '#'.$tag->name);
        $bannedAuthor->update(['status' => 'blocked']);
        $this->makePost($author, '#'.$tag->name, ['status' => 'draft']);
        $this->makePost($author, '#'.$tag->name, ['status' => 'deleted']);
        $this->makePost($author, '#'.$tag->name, ['status' => 'processing_video']);
        $uri = '/api/v1/tags/'.$tag->slug.'/posts';
        $this->getJson($uri.'?sort=latest&per_page=1')->assertOk()
            ->assertJsonPath('data.0.id', $blocked->id)->assertJsonPath('meta.has_more', true);
        $this->getJson($uri.'?sort=latest&per_page=1&page=2')->assertOk()->assertJsonPath('data.0.id', $latest->id);
        $this->getJson($uri.'?sort=popular')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.id', $old->id);
        $viewer = $this->user();
        Block::create(['blocker_id' => $viewer->id, 'blocked_id' => $blockedAuthor->id]);
        $this->actingAs($viewer, 'sanctum');
        $data = $this->getJson($uri)->assertOk()->json('data');
        $this->assertEqualsCanonicalizing([$old->id, $latest->id, $sensitive->id], array_column($data, 'id'));
        $this->assertNotContains($hidden->id, array_column($data, 'id'));
        Block::where('blocker_id', $viewer->id)->delete();
        Block::create(['blocker_id' => $blockedAuthor->id, 'blocked_id' => $viewer->id]);
        $this->getJson($uri)->assertOk()->assertJsonCount(3, 'data');
        $this->getJson($uri.'?per_page=51')->assertUnprocessable()->assertJsonPath('status', 'error');
        $this->getJson($uri.'?sort=unknown')->assertUnprocessable();
    }

    public function test_optional_bearer_auth_reads_authenticated_resources(): void
    {
        $viewer = $this->user();
        $tag = $this->tag();
        $post = $this->makePost($viewer, '#'.$tag->name, ['is_sensitive' => true]);
        $token = $viewer->createToken('tags-test')->plainTextToken;
        Auth::forgetGuards();
        Auth::shouldUse('web');
        $this->withToken($token)->getJson('/api/v1/tags/'.$tag->slug.'/posts')->assertOk()
            ->assertJsonPath('data.0.id', $post->id)->assertJsonPath('data.0.meta.permissions.can_edit', true);
    }

    public function test_trending_uses_recent_posts_then_total_and_excludes_banned_tags(): void
    {
        $author = $this->user();
        $prefix = 'trend'.Str::lower(Str::random(8));
        $warm = app(TagService::class)->findOrCreate($prefix.'warm');
        $cold = app(TagService::class)->findOrCreate($prefix.'cold');
        $banned = app(TagService::class)->findOrCreate($prefix.'banned');
        $this->makePost($author, '#'.$warm->name);
        $this->makePost($author, '#'.$warm->name, ['created_at' => now()->subDays(8)]);
        $this->makePost($author, '#'.$cold->name, ['created_at' => now()->subDays(8)]);
        $banned->update(['status' => 'banned']);
        $data = $this->getJson('/api/v1/tags/trending?limit=50')->assertOk()->json('data');
        $warmData = collect($data)->firstWhere('id', $warm->id);
        $this->assertSame(1, $warmData['recent_posts_count']);
        $this->assertSame(2, $warmData['posts_count']);
        $this->assertNotContains($banned->id, array_column($data, 'id'));
        $this->getJson('/api/v1/tags/search?q='.$prefix)->assertOk()->assertJsonPath('data.0.id', $warm->id);
    }

    public function test_search_uses_literal_underscores_and_featured_tags_are_prioritized(): void
    {
        $prefix = 'search'.Str::lower(Str::random(8));
        $literal = app(TagService::class)->findOrCreate($prefix.'_tag');
        $other = app(TagService::class)->findOrCreate($prefix.'xtag');
        $other->update(['is_featured' => true]);
        $this->getJson('/api/v1/tags/search?q='.$prefix.'_')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $literal->id);
        $this->getJson('/api/v1/tags/search?q='.$prefix)->assertOk()
            ->assertJsonPath('data.0.id', $other->id);
    }

    public function test_notifications_deduplicate_followers_and_skip_blocks_and_author(): void
    {
        Notification::fake();
        $author = $this->user();
        $follower = $this->user();
        $blocked = $this->user();
        $first = $this->tag();
        $second = $this->tag();
        foreach ([$author, $follower, $blocked] as $user) {
            $user->followedTags()->attach([$first->id, $second->id]);
        }
        Block::create(['blocker_id' => $blocked->id, 'blocked_id' => $author->id]);
        $post = $this->makePost($author, '#'.$first->name.' #'.$second->name);
        app(NotifyTagFollowers::class)->handle(new TaggedPostPublished($post->id));
        Notification::assertSentToTimes($follower, TagPostPublishedNotification::class, 1);
        Notification::assertNotSentTo($author, TagPostPublishedNotification::class);
        Notification::assertNotSentTo($blocked, TagPostPublishedNotification::class);
        Notification::assertSentTo($follower, TagPostPublishedNotification::class, function ($notification, $channels) use ($post, $follower) {
            $this->assertSame(['database'], $channels);
            $this->assertSame(Notifications::TAG_POST_PUBLISHED, $notification->databaseType());
            $this->assertSame($post->hash_id, $notification->toDatabase($follower)['entity']['hash_id']);
            return true;
        });
    }

    public function test_database_notification_uses_existing_notification_resource_fields(): void
    {
        $author = $this->user();
        $follower = $this->user();
        $tag = $this->tag();
        $follower->followedTags()->attach($tag->id);
        $post = $this->makePost($author, '#'.$tag->name);
        app(NotifyTagFollowers::class)->handle(new TaggedPostPublished($post->id));
        $notification = $follower->notifications()->where('type', Notifications::TAG_POST_PUBLISHED)->sole();
        $this->assertSame($post->id, $notification->data['entity']['id']);
        $this->assertSame($post->hash_id, $notification->data['entity']['hash_id']);
        $this->assertSame($author->id, $notification->data['actor']['id']);
        $this->assertStringContainsString($tag->name, $notification->message);
    }

    public function test_admin_can_feature_ban_and_merge_tags_with_pivot_deduplication_and_audit(): void
    {
        $admin = $this->user('root');
        $viewer = $this->user();
        $source = $this->tag();
        $target = $this->tag();
        $both = $this->makePost($admin, '#'.$source->name.' #'.$target->name);
        $onlySource = $this->makePost($admin, '#'.$source->name);
        $viewer->followedTags()->attach([$source->id, $target->id]);
        $admin->followedTags()->attach($source->id);
        $this->actingAs($admin);
        $this->get(route('admin.tags.index', ['q' => $source->name, 'sort' => 'posts']))->assertOk()->assertSee($source->name);
        $this->get(route('admin.tags.show', $source->id))->assertOk();
        $this->post(route('admin.tags.update', $source->id), [
            'status' => 'banned', 'is_featured' => '1', 'description' => 'Tag description',
        ])->assertRedirect();
        $this->assertSame(TagStatus::BANNED, $source->refresh()->status);
        $this->assertTrue($source->is_featured);
        $this->post(route('admin.tags.merge', $source->id), ['target_id' => $source->id])->assertSessionHasErrors('target_id');
        $this->post(route('admin.tags.merge', $source->id), ['target_id' => $target->id])->assertRedirect(route('admin.tags.show', $target->id));
        $this->assertDatabaseMissing('tags', ['id' => $source->id]);
        $this->assertSame(2, $target->refresh()->posts_count);
        $this->assertSame(2, $target->followers_count);
        $this->assertTrue($target->is_featured);
        $this->assertSame(1, DB::table('post_tag')->where('post_id', $both->id)->count());
        $this->assertDatabaseHas('post_tag', ['post_id' => $onlySource->id, 'tag_id' => $target->id]);
        $this->assertSame(2, TagFollow::where('tag_id', $target->id)->count());
        $this->assertDatabaseHas('tag_aliases', ['name' => $source->name, 'tag_id' => $target->id]);
        $this->assertSame(1, AdminConfigChangeLog::where('config_key', 'tags')->where('action', 'merged')->where('subject_id', $source->id)->count());
        $this->getJson('/api/v1/tags/'.$source->slug)->assertOk()->assertJsonPath('data.id', $target->id)->assertJsonPath('data.aliases.0', $source->name);
        $both->update(['content' => 'Edited #'.$source->name]);
        $this->assertSame(2, $target->refresh()->posts_count);
        $both->delete();
        $this->assertSame(1, $target->refresh()->posts_count);
        $this->actingAs($viewer, 'sanctum');
        $this->deleteJson('/api/v1/tags/'.$source->slug.'/follow')->assertOk()->assertJsonPath('data.followers_count', 1);
        $this->get(route('admin.tags.index'))->assertRedirect(route('admin.auth.login'));
    }

    public function test_followed_tags_source_uses_existing_explore_feed_and_visibility(): void
    {
        $viewer = $this->user('root');
        $author = $this->user();
        $tag = $this->tag();
        $other = $this->tag();
        $wanted = $this->makePost($author, '#'.$tag->name);
        $this->makePost($author, '#'.$other->name);
        $blockedAuthor = $this->user();
        $this->makePost($blockedAuthor, '#'.$tag->name);
        Block::create(['blocker_id' => $blockedAuthor->id, 'blocked_id' => $viewer->id]);
        $viewer->followedTags()->attach($tag->id);
        $this->actingAs($viewer, 'sanctum');
        $this->postJson('/api/explore/posts', ['filter' => ['source' => 'tags']])->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $wanted->id);
        $tag->update(['status' => 'banned']);
        $this->postJson('/api/explore/posts', ['filter' => ['source' => 'tags']])->assertOk()->assertJsonCount(0, 'data');
    }

    private function user(string $role = 'user'): User
    {
        $suffix = Str::lower(Str::random(12));
        return User::create([
            'first_name' => 'Tags', 'last_name' => 'Tester', 'username' => 'tags_'.$suffix,
            'email' => 'tags_'.$suffix.'@example.com', 'password' => bcrypt('test-password'),
            'status' => 'active', 'role' => $role, 'tips' => [],
        ]);
    }

    private function tag(): Tag
    {
        return app(TagService::class)->findOrCreate('tag'.Str::lower(Str::random(12)));
    }

    private function makePost(User $author, string $content, array $attributes = []): Post
    {
        return Post::create(array_merge([
            'user_id' => $author->id, 'content' => $content, 'type' => 'text', 'status' => 'active',
        ], $attributes));
    }
}
