<?php

namespace Tests\Feature\Media;

use App\Actions\Media\DeleteMediaAction;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Story\StoryStatus;
use App\Enums\Story\StoryType;
use App\Enums\User\UserStatus;
use App\Models\Media;
use App\Models\StoryFrame;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Feature\Marketing\Concerns\CreatesUsers;
use Tests\TestCase;

class DeleteMediaActionTest extends TestCase
{
    use DatabaseTransactions, CreatesUsers;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_unprocessed_video_deletes_local_source_public_thumbnail_and_database_record(): void
    {
        $sourcePath = 'media/stories/videos/draft.mp4';
        $thumbnailPath = 'media/stories/thumbnails/draft.jpg';
        Storage::disk('local')->put($sourcePath, 'draft-video');
        Storage::disk('public')->put($thumbnailPath, 'draft-thumbnail');

        $media = Media::create([
            'mediaable_id' => 1,
            'mediaable_type' => StoryFrame::class,
            'source_path' => $sourcePath,
            'thumbnail_path' => $thumbnailPath,
            'type' => MediaType::VIDEO,
            'status' => MediaStatus::UNPROCESSED,
            'disk' => 'public',
            'thumbnail_disk' => 'public',
            'size' => 11,
            'thumbnail_size' => 15,
        ]);

        $this->assertTrue((new DeleteMediaAction($media))->execute());

        Storage::disk('local')->assertMissing($sourcePath);
        Storage::disk('public')->assertMissing($thumbnailPath);
        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_story_editor_rejects_ambiguous_or_missing_media_and_removes_all_legacy_rows(): void
    {
        config(['security.app_key.enabled' => false]);
        $user = $this->makeUser(['status' => UserStatus::ACTIVE]);
        $story = $user->story()->create(['story_uuid' => (string) Str::uuid(), 'updated_at' => now()]);
        $frame = $story->frames()->create(['status' => StoryStatus::DRAFT, 'meta' => []]);
        $files = ['stories/legacy-a.jpg', 'stories/legacy-b.jpg'];

        foreach ($files as $path) {
            Storage::disk('public')->put($path, 'story-image');
            $frame->media()->create([
                'source_path' => $path,
                'type' => MediaType::IMAGE,
                'status' => MediaStatus::PROCESSED,
                'disk' => 'public',
                'size' => 11,
            ]);
        }

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/story/editor/create', ['content' => 'Do not publish ambiguous media'])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('api/error.story_media_replace_required'));
        $this->assertSame(StoryStatus::DRAFT, $frame->fresh()->status);
        $staleMediaId = $frame->media()->value('id');
        $latestMediaId = $frame->media()->latest('id')->value('id');

        $this->deleteJson('/api/story/editor/media/delete', ['media_id' => $latestMediaId])->assertOk();
        $this->assertSame(0, $frame->media()->count());
        foreach ($files as $path) {
            Storage::disk('public')->assertMissing($path);
        }

        $currentPath = 'stories/current.jpg';
        Storage::disk('public')->put($currentPath, 'current-image');
        $currentMedia = $frame->media()->create([
            'source_path' => $currentPath,
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'disk' => 'public',
            'size' => 13,
        ]);

        $this->postJson('/api/story/editor/create', ['media_id' => $staleMediaId, 'content' => 'Stale preview'])
            ->assertStatus(409)
            ->assertJsonPath('reason', 'story_media_changed');
        $this->deleteJson('/api/story/editor/media/delete', ['media_id' => $staleMediaId])
            ->assertStatus(409)
            ->assertJsonPath('reason', 'story_media_changed');
        $this->assertDatabaseHas('media', ['id' => $currentMedia->id]);
        Storage::disk('public')->assertExists($currentPath);

        $this->deleteJson('/api/story/editor/media/delete', ['media_id' => $currentMedia->id])->assertOk();

        $invalidMedia = $frame->media()->create([
            'source_path' => '',
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'disk' => 'public',
            'size' => 11,
        ]);

        $this->postJson('/api/story/editor/create', ['media_id' => $invalidMedia->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('api/error.story_media_unavailable'));
        $this->assertSame(StoryStatus::DRAFT, $frame->fresh()->status);

        Storage::disk('public')->makeDirectory('stories/directory');
        $invalidMedia->update(['source_path' => 'stories/directory']);
        $this->postJson('/api/story/editor/create', ['media_id' => $invalidMedia->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('api/error.story_media_unavailable'));

        $videoPath = 'stories/draft-video.mp4';
        Storage::disk('local')->put($videoPath, 'draft-video');
        $frame->update(['type' => StoryType::VIDEO]);
        $frame->media()->delete();
        $video = $frame->media()->create([
            'source_path' => $videoPath,
            'thumbnail_path' => '',
            'type' => MediaType::VIDEO,
            'status' => MediaStatus::UNPROCESSED,
            'disk' => 'public',
            'thumbnail_disk' => 'public',
            'size' => 11,
        ]);

        $this->postJson('/api/story/editor/create', ['media_id' => $video->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', __('api/error.story_media_unavailable'));
        $this->assertSame(StoryStatus::DRAFT, $frame->fresh()->status);
    }
}
