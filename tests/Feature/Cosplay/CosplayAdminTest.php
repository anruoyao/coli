<?php

namespace Tests\Feature\Cosplay;

use App\Http\Middleware\UserOnlineMiddleware;
use App\Models\AdminConfigChangeLog;
use App\Models\Character;
use App\Models\Media;
use App\MediaApi\Giphy\Giphy;
use App\Models\Post;
use App\Models\Series;
use App\Models\User;
use App\Services\Seo\SeoResolver;
use App\Settings\SeoSettings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class CosplayAdminTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['security.app_key.enabled' => false, 'logging.log_requests' => false]);
        $this->withoutMiddleware(UserOnlineMiddleware::class);
        Cache::forever('frontend_build_number', 1);
    }

    public function test_admin_forms_search_featured_order_and_seo(): void
    {
        $this->actingAs($this->makeUser('admin'));
        $series = Series::create(['name' => 'Archive '.Str::random(12)]);
        $character = $series->characters()->create(['name' => 'Archived character '.Str::random(12), 'aliases' => ['月光少女']]);
        $other = Character::create(['name' => 'Other '.Str::random(12)]);
        $this->get(route('admin.cosplay.characters.index', ['q' => '月光', 'series_id' => $series->id, 'status' => 'active']))
            ->assertOk()->assertSee($character->name)->assertDontSee($other->name);
        $this->get(route('admin.cosplay.series.index'))->assertOk()->assertSee($series->name);
        $this->get(route('admin.cosplay.characters.create'))->assertOk();
        $createdName = 'Created series '.Str::random(12);
        $this->post(route('admin.cosplay.series.store'), [
            'name' => $createdName, 'alias_text' => 'New alias', 'status' => 'draft',
        ])->assertRedirect();
        $created = Series::where('name', $createdName)->firstOrFail();
        $this->assertSame(['New alias'], $created->aliases);
        $this->assertSame('draft', $created->status->value);
        $this->get(route('admin.cosplay.series.edit', $series->id))->assertOk();
        $this->get(route('admin.cosplay.characters.edit', $character->id))->assertOk();
        $this->post(route('admin.cosplay.characters.update', $character->id), [
            'name' => $character->name,
            'alias_text' => "月光少女\n   \nMoonlight, 月光少女",
            'series_id' => $series->id,
            'seo_title' => 'Custom character title',
            'seo_description' => 'Custom description',
            'seo_keywords' => 'cosplay, character',
            'featured_order' => 2,
        ])->assertRedirect(route('admin.cosplay.characters.edit', $character->id));
        $this->assertSame(['月光少女', 'Moonlight'], $character->fresh()->aliases);
        $this->assertSame('Custom character title', $character->fresh()->seo_title);
        $this->post(route('admin.cosplay.characters.featured'), ['positions' => [$character->id => '', $other->id => 0]])
            ->assertRedirect();
        $this->assertNull($character->fresh()->featured_order);
        $this->getJson('/api/v1/characters?per_page=1')->assertOk()->assertJsonPath('data.0.id', $other->id);
        $this->assertTrue(AdminConfigChangeLog::where('config_key', 'cosplay')->where('action', 'featured')->exists());

        $settings = app(SeoSettings::class);
        $settings->seo_head_enabled = true;
        $seo = app(SeoResolver::class)->resolve('characters/'.$character->slug);
        $this->assertSame('Custom character title', $seo->title);
        $this->assertSame('Custom description', $seo->description);
        $this->assertSame(url('characters/'.$character->slug), $seo->canonical);
        $this->assertStringContainsString($character->name, view($seo->bodyView, ['seo' => $seo, 'data' => $seo->data])->render());
        $character->update(['status' => 'inactive']);
        $this->assertNull(app(SeoResolver::class)->resolve('characters/'.$character->slug));
    }

    public function test_merge_preview_confirmation_transfers_works_and_audits(): void
    {
        $admin = $this->makeUser('moderator');
        $this->actingAs($admin);
        $source = Series::create(['name' => 'Source '.Str::random(12), 'aliases' => ['原作别名']]);
        $target = Series::create(['name' => 'Target '.Str::random(12)]);
        $character = $source->characters()->create(['name' => 'Move '.Str::random(12)]);
        $post = Post::create(['user_id' => $admin->id, 'type' => 'text', 'status' => 'active', 'content' => 'Merge work']);
        $work = $post->cosplayWork()->create(['series_id' => $source->id, 'character_id' => $character->id]);
        $this->get(route('admin.cosplay.works.show', $work->id))->assertOk()->assertSee('Merge work');
        $this->get(route('admin.cosplay.series.merge.preview', ['id' => $source->id, 'target_id' => $target->id]))
            ->assertOk()->assertSee($source->name)->assertSee($target->name)->assertSee('原作别名');
        $this->post(route('admin.cosplay.series.merge', $source->id), ['target_id' => $target->id])
            ->assertSessionHasErrors('confirmed');
        $this->assertNotSoftDeleted('series', ['id' => $source->id]);
        $this->post(route('admin.cosplay.series.merge', $source->id), ['target_id' => $source->id, 'confirmed' => 1])
            ->assertSessionHasErrors('target_id');
        $this->post(route('admin.cosplay.series.merge', $source->id), ['target_id' => $target->id, 'confirmed' => 1])
            ->assertRedirect(route('admin.cosplay.series.edit', $target->id));
        $this->assertSame($target->id, $character->fresh()->series_id);
        $this->assertSame($target->id, $work->fresh()->series_id);
        $this->assertSoftDeleted('series', ['id' => $source->id]);
        $log = AdminConfigChangeLog::where('config_key', 'cosplay')->where('action', 'merged')->latest('id')->firstOrFail();
        $this->assertSame($admin->id, $log->admin_id);
        $this->assertSame(1, $log->changes['impact']['source_works']);
        $this->assertContains('原作别名', $target->fresh()->aliases);
        $this->get(route('admin.cosplay.audit'))->assertOk()->assertSee('merged');
    }

    public function test_review_flags_are_audited_and_preserved_when_author_edits(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        $character = Character::create(['name' => 'Review '.Str::random(12)]);
        $post = Post::create(['user_id' => $admin->id, 'type' => 'text', 'status' => 'active', 'content' => 'Review linked post']);
        $work = $post->cosplayWork()->create(['character_id' => $character->id]);
        $this->get(route('admin.cosplay.works'))->assertOk()->assertSee('Review linked post');
        $this->post(route('admin.cosplay.works.flag', $work->id), ['is_flagged' => 1])->assertRedirect();
        $this->assertTrue($work->fresh()->is_flagged);
        $this->post(route('admin.cosplay.works.flag', $work->id), ['is_flagged' => 1, 'moderation_note' => 'Wrong character'])
            ->assertRedirect();
        $this->assertTrue($work->fresh()->is_flagged);
        $this->get(route('admin.cosplay.works', ['flagged' => '1']))->assertOk()->assertSee('Wrong character');
        $this->patchJson('/api/post/editor/'.$post->id, ['cosplay' => ['location' => 'Studio']])->assertOk();
        $this->assertTrue($work->fresh()->is_flagged);
        $this->post(route('admin.cosplay.works.flag', $work->id), ['is_flagged' => 0, 'moderation_note' => 'Resolved'])->assertRedirect();
        $this->assertFalse($work->fresh()->is_flagged);
        $this->assertSame(3, AdminConfigChangeLog::where('config_key', 'cosplay')->where('action', 'work_reviewed')->count());
    }

    public function test_image_selection_validates_public_post_media(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin);
        $post = Post::create(['user_id' => $admin->id, 'type' => 'image', 'status' => 'active', 'content' => 'Archive image']);
        $image = Media::withoutEvents(fn () => $post->media()->create([
            'source_path' => 'https://example.com/catalog-image.jpg',
            'disk' => Giphy::getDisk(), 'type' => 'image', 'status' => 'processed', 'visibility' => 'visible',
        ]));
        $character = Character::create(['name' => 'Image '.Str::random(12)]);
        $this->get(route('admin.cosplay.characters.edit', ['id' => $character->id, 'media_post' => $post->id]))
            ->assertOk()->assertSee('https://example.com/catalog-image.jpg');
        $this->post(route('admin.cosplay.characters.update', $character->id), [
            'name' => $character->name, 'avatar_media_id' => $image->id,
        ])->assertRedirect();
        $this->assertSame($image->id, $character->fresh()->avatar_media_id);
        $image->update(['visibility' => 'hidden']);
        $this->post(route('admin.cosplay.characters.update', $character->id), [
            'name' => $character->name, 'avatar_media_id' => $image->id,
        ])->assertSessionHasErrors('avatar_media_id');
    }

    public function test_catalog_routes_reject_regular_users_and_related_pages_filter_status(): void
    {
        $this->actingAs($this->makeUser('user'));
        $this->get(route('admin.cosplay.characters.index'))->assertRedirect(route('admin.auth.login'));
        $this->post(route('admin.cosplay.series.store'), ['name' => 'Denied'])->assertRedirect(route('admin.auth.login'));
        $this->assertDatabaseMissing('series', ['name' => 'Denied']);
        $series = Series::create(['name' => 'Related '.Str::random(12)]);
        $character = $series->characters()->create(['name' => 'Main '.Str::random(12)]);
        $related = $series->characters()->create(['name' => 'Related '.Str::random(12)]);
        $series->characters()->create(['name' => 'Hidden '.Str::random(12), 'status' => 'inactive']);
        $this->getJson('/api/v1/characters/'.$character->slug.'/related')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $related->id);
        $this->getJson('/api/v1/characters/'.$character->slug.'/related?per_page=0')->assertUnprocessable();
    }

    private function makeUser(string $role): User
    {
        $suffix = Str::lower(Str::random(12));

        return User::create([
            'first_name' => 'Catalog', 'last_name' => 'Tester', 'username' => 'p02a_'.$suffix,
            'email' => 'p02a_'.$suffix.'@example.com', 'password' => bcrypt('test-password'),
            'status' => 'active', 'role' => $role, 'tips' => [], 'created_at' => now()->subDays(30),
        ]);
    }
}
