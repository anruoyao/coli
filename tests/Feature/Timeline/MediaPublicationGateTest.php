<?php

namespace Tests\Feature\Timeline;

use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Post\PostStatus;
use App\Enums\Post\PostType;
use App\Events\User\Timeline\MediaProcessedEvent;
use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Jobs\User\Timeline\ConvertAndCompressPostAudio;
use App\Jobs\User\Timeline\ConvertAndCompressPostVideo;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use App\Services\Censor\ForbiddenWordIndexStore;
use App\Services\Censor\ForbiddenWordMatcher;
use App\Services\Filesystem\Upload\AudioUploadService;
use App\Services\Filesystem\Upload\VideoUploadService;
use FFMpeg\Format\Audio\Mp3;
use FFMpeg\Format\Video\X264;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsesForbiddenWordArtifacts;
use Tests\TestCase;
use Throwable;

class MediaPublicationGateTest extends TestCase
{
    use DatabaseTransactions, UsesForbiddenWordArtifacts;

    private const BLOCKED_WORD = 'blockedphrase';
    private const PUBLIC_PATH = 'publication-gate/processed-media';

    protected function setUp(): void
    {
        parent::setUp();
        $this->isolateForbiddenWordArtifacts();

        Storage::fake('local');
        Storage::fake('public');
        Event::fake([MediaProcessedEvent::class]);
        Notification::fake();
        config(['brand.videos_watermark_enabled' => false]);
    }

    /** @return iterable<string, array{string}> */
    public static function mediaKinds(): iterable
    {
        return [
            'video' => ['video'],
            'audio' => ['audio'],
        ];
    }

    #[DataProvider('mediaKinds')]
    public function test_blocked_content_before_upload_prevents_public_upload_and_leaves_a_draft(string $kind): void
    {
        [$post, $media, $tempPath] = $this->makeProcessingPost($kind, self::BLOCKED_WORD.' in the post');
        $this->prepareReadyForbiddenWordIndex();
        $publicPath = $this->configureProcessingServices($kind, $tempPath, null, expectUpload: false);

        $this->runMediaJob($kind, $post);

        $this->assertSame(PostStatus::DRAFT, $post->refresh()->status);
        $refreshedMedia = Media::query()->findOrFail($media->id);
        $this->assertSame(MediaStatus::PROCESSING, $refreshedMedia->status);
        $this->assertSame('media-gate/'.$kind.'/source', $refreshedMedia->source_path);
        Storage::disk('public')->assertMissing($publicPath);
        $this->assertDatabaseHas('post_moderation_decisions', [
            'post_id' => $post->id,
            'entrypoint' => $kind.'_processing',
            'decision' => 'blocked',
        ]);
    }

    #[DataProvider('mediaKinds')]
    public function test_content_blocked_during_upload_removes_public_file_and_leaves_a_draft(string $kind): void
    {
        [$post, $media, $tempPath] = $this->makeProcessingPost($kind, 'Initially safe content');
        $this->prepareReadyForbiddenWordIndex();
        $afterUpload = function () use ($post): void {
            Post::query()->whereKey($post->id)->update(['content' => self::BLOCKED_WORD.' added during upload']);
        };
        $publicPath = $this->configureProcessingServices($kind, $tempPath, $afterUpload);

        $this->runMediaJob($kind, $post);

        $this->assertSame(PostStatus::DRAFT, $post->refresh()->status);
        $refreshedMedia = Media::query()->findOrFail($media->id);
        $this->assertSame(MediaStatus::PROCESSING, $refreshedMedia->status);
        $this->assertSame('media-gate/'.$kind.'/source', $refreshedMedia->source_path);
        Storage::disk('public')->assertMissing($publicPath);
        $this->assertDatabaseHas('post_moderation_decisions', [
            'post_id' => $post->id,
            'entrypoint' => $kind.'_processing',
            'decision' => 'blocked',
        ]);
    }

    #[DataProvider('mediaKinds')]
    public function test_unavailable_final_gate_removes_public_file_and_rethrows_for_retry(string $kind): void
    {
        [$post, $media, $tempPath] = $this->makeProcessingPost($kind, 'Initially safe content');
        $this->prepareReadyForbiddenWordIndex();
        $afterUpload = function (): void {
            Cache::store('array')->forever('moderation:forbidden:state', [
                'status' => 'pending',
                'version' => 9002,
                'enabled' => true,
                'mode' => 'block',
                'settings_pending' => false,
            ]);
            ForbiddenWordIndexStore::clearLocalCache();
        };
        $publicPath = $this->configureProcessingServices($kind, $tempPath, $afterUpload);

        $caught = null;
        try {
            $this->runMediaJob($kind, $post);
        } catch (Throwable $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(ForbiddenWordIndexUnavailableException::class, $caught);
        $this->assertSame(PostStatus::PROCESSING_VIDEO, $post->refresh()->status);
        $refreshedMedia = Media::query()->findOrFail($media->id);
        $this->assertSame(MediaStatus::PROCESSING, $refreshedMedia->status);
        $this->assertSame('media-gate/'.$kind.'/source', $refreshedMedia->source_path);
        Storage::disk('public')->assertMissing($publicPath);
    }

    #[DataProvider('mediaKinds')]
    public function test_allowed_media_activates_post_once_and_keeps_processed_public_file(string $kind): void
    {
        [$post, $media, $tempPath] = $this->makeProcessingPost($kind, 'Safe media publication');
        $this->prepareReadyForbiddenWordIndex();
        $publicPath = $this->configureProcessingServices($kind, $tempPath, null);

        $this->runMediaJob($kind, $post);

        $this->assertSame(PostStatus::ACTIVE, $post->refresh()->status);
        $refreshedMedia = Media::query()->findOrFail($media->id);
        $this->assertSame(MediaStatus::PROCESSED, $refreshedMedia->status);
        $this->assertSame($publicPath, $refreshedMedia->source_path);
        $this->assertSame(1, $post->user()->firstOrFail()->publications_count);
        Storage::disk('public')->assertExists($publicPath);
        Event::assertDispatchedTimes(MediaProcessedEvent::class, 1);
    }

    /** @return array{Post, Media, string} */
    private function makeProcessingPost(string $kind, string $content): array
    {
        $suffix = Str::lower(Str::random(12));
        $user = User::create([
            'first_name' => 'Media',
            'last_name' => 'Gate Tester',
            'username' => 'media_gate_'.$suffix,
            'email' => 'media_gate_'.$suffix.'@example.com',
            'password' => bcrypt('test-password'),
            'status' => 'active',
            'tips' => [],
            'created_at' => now()->subDays(30),
        ]);

        $post = Post::create([
            'user_id' => $user->id,
            'type' => $kind === 'video' ? PostType::VIDEO : PostType::AUDIO,
            'status' => PostStatus::PROCESSING_VIDEO,
            'content' => $content,
        ]);
        $tempPath = 'media-gate/'.$kind.'/source';
        Storage::disk('local')->put($tempPath, 'source media bytes');

        $media = $post->media()->create([
            'source_path' => $tempPath,
            'type' => $kind === 'video' ? MediaType::VIDEO : MediaType::AUDIO,
            'status' => MediaStatus::PROCESSING,
            'disk' => 'public',
            'extension' => $kind === 'video' ? 'mov' : 'wav',
            'mime' => $kind === 'video' ? 'video/quicktime' : 'audio/wav',
            'size' => 100,
            'metadata' => $kind === 'audio' ? ['file_name' => 'voice.wav'] : [],
        ]);

        return [$post, $media, $tempPath];
    }

    /**
     * @param null|callable():void $afterUpload
     */
    private function configureProcessingServices(string $kind, string $tempPath, ?callable $afterUpload, bool $expectUpload = true): string
    {
        $publicPath = self::PUBLIC_PATH.'/'.$kind.'.'.($kind === 'video' ? 'mp4' : 'mp3');
        $compressedPath = 'tmp/'.$kind.'s/compressed-test.'.($kind === 'video' ? 'mp4' : 'mp3');
        $compressedAbsolutePath = Storage::disk('local')->path($compressedPath);
        $sourceAbsolutePath = Storage::disk('local')->path($tempPath);
        $this->assertFileExists($sourceAbsolutePath);

        $ffmpeg = Mockery::mock();
        $mediaProcessor = Mockery::mock();
        $ffmpeg->shouldReceive('open')->once()->with($sourceAbsolutePath)->andReturn($mediaProcessor);
        $mediaProcessor->shouldReceive('save')->once()->andReturnUsing(function ($format, string $path) use ($kind): void {
            $this->assertSame($kind === 'video' ? X264::class : Mp3::class, $format::class);
            $directory = dirname($path);
            if (! is_dir($directory)) {
                mkdir($directory, 0777, true);
            }
            file_put_contents($path, 'compressed media bytes');
        });

        if ($kind === 'video') {
            $uploadService = Mockery::mock(VideoUploadService::class);
            $uploadService->videoDefaultExtension = 'mp4';
            $uploadService->shouldReceive('generateVideoTemporaryFilePath')
                ->once()->with('compressed.mp4')->andReturn($compressedPath);
            $uploadService->shouldReceive('getFFMpeg')->once()->andReturn($ffmpeg);
        } else {
            $uploadService = Mockery::mock(AudioUploadService::class);
            $uploadService->audioDefaultExtension = 'mp3';
            $uploadService->shouldReceive('generateAudioTemporaryFilePath')
                ->once()->with('compressed.mp3')->andReturn($compressedPath);
            $uploadService->shouldReceive('getFFMpeg')->once()->andReturn($ffmpeg);
        }

        if ($expectUpload) {
            $uploadService->shouldReceive('setStorageDisk')->once()->andReturnSelf();
            $uploadService->shouldReceive('setNamespace')->once()->andReturnSelf();
            if ($kind === 'audio') {
                $uploadService->shouldReceive('getAudioDuration')->once()->with($compressedPath)
                    ->andReturn(['hours' => '00', 'minutes' => '00', 'seconds' => '05']);
            }
            $uploadService->shouldReceive('upload')->once()->with($compressedAbsolutePath)->andReturnUsing(
                function () use ($kind, $publicPath, $afterUpload): array {
                    Storage::disk('public')->put($publicPath, 'public uploaded bytes');
                    if ($afterUpload !== null) {
                        $afterUpload();
                    }

                    return $kind === 'video'
                        ? ['video_path' => $publicPath]
                        : ['audio_path' => $publicPath];
                },
            );
        } else {
            $uploadService->shouldNotReceive('upload');
        }

        $this->app->instance($kind === 'video' ? VideoUploadService::class : AudioUploadService::class, $uploadService);

        return $publicPath;
    }

    private function runMediaJob(string $kind, Post $post): void
    {
        if ($kind === 'video') {
            (new ConvertAndCompressPostVideo($post))->handle();
            return;
        }

        (new ConvertAndCompressPostAudio($post))->handle();
    }

    private function prepareReadyForbiddenWordIndex(): void
    {
        config(['moderation.forbidden_words.cache_store' => 'array']);
        $cache = Cache::store('array');
        $cache->flush();
        $version = 9001;
        $snapshot = ForbiddenWordMatcher::fromRules([
            ['id' => 1, 'word' => self::BLOCKED_WORD],
        ])->toSnapshot();
        $cache->forever('moderation:forbidden:state', [
            'status' => 'ready',
            'version' => $version,
            'enabled' => true,
            'mode' => 'block',
            'settings_pending' => false,
            'artifact' => $this->packForbiddenWordSnapshot($snapshot, $version),
        ]);
        config(['moderation.forbidden_words.enabled' => false, 'moderation.forbidden_words.mode' => 'observe']);
        ForbiddenWordIndexStore::clearLocalCache();
    }
}
