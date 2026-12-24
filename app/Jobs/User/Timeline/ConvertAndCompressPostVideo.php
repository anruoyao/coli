<?php

namespace App\Jobs\User\Timeline;

use Exception;
use App\Models\Post;
use App\Exceptions\ForbiddenWordIndexUnavailableException;
use App\Constants\Filesystem;
use FFMpeg\Format\Video\X264;
use App\Enums\Post\PostStatus;
use App\Enums\Media\MediaStatus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Events\User\Timeline\MediaProcessedEvent;
use App\Services\Filesystem\Delete\FileDeleteService;
use App\Services\Filesystem\Upload\VideoUploadService;
use App\Services\Censor\PostPublicationGuard;
use App\Services\Censor\PostPublicationRejectionService;
use Throwable;

class ConvertAndCompressPostVideo implements ShouldQueue
{
    use Queueable;

    public $timeout = (60 * 30); // 30 minutes

    private $postData;

    // 本次转码生成的压缩临时文件路径，失败时用于清理，防止 tmp 目录残留
    private ?string $compressedTempPath = null;

    public function __construct(Post $postData)
    {
        $this->postData = $postData;
    }

    public function handle(): void
    {
        $uploadedPublicPath = null;
        $uploadDisk = null;
        $activated = false;

        try {
            $videoUploadService = app(VideoUploadService::class);
            $fileDeleteService = app(FileDeleteService::class);

            $postMedia = $this->postData->media()->first();

            if (! $videoUploadService) {
                throw new Exception('Required services are not available. Ensure that fileUploaderService and ffmpegService are properly injected.');
            }

            // Get video video local temporary path
            $videoTempOldPath = $postMedia->source_path;

            // Generate new video temporary path for compressed video marking it as compressed. [compressed.mp4]
            $videoTempNewPath = $videoUploadService->generateVideoTemporaryFilePath("compressed.{$videoUploadService->videoDefaultExtension}");
            $this->compressedTempPath = $videoTempNewPath;

            $ffmpeg = $videoUploadService->getFFMpeg();
            $videoOldAbsLocalPath = storage_local_path($videoTempOldPath);
            $videoNewAbsLocalPath = storage_local_path($videoTempNewPath);

            if(config('logging.debugging.video_process_logging')) {
                $fileOldExists = (file_exists($videoOldAbsLocalPath)) ? 'Yes' : 'No';

                Log::info("Video with path: {$videoOldAbsLocalPath} loaded. Video file exists: {$fileOldExists}");
            }

            // Compress video and save to new path converting it to mp4
            $video = $ffmpeg->open($videoOldAbsLocalPath);
            $format = new X264();
            $format = $format->setKiloBitrate(1000);

            if(config('brand.videos_watermark_enabled')) {
                $watermarkConfig = config('assets.watermark');
                $video->filters()->watermark(public_path($watermarkConfig['local_path']), [
                    'position' => $watermarkConfig['video']['position'],
                    'x' => $watermarkConfig['video']['x'],
                    'y' => $watermarkConfig['video']['y'],
                ]);
            }

            $video->save($format, $videoNewAbsLocalPath);

            if(file_exists($videoNewAbsLocalPath)) {
                // Check the latest post text before uploading a public media file.
                $gateState = DB::transaction(function (): string {
                    $post = Post::where('status', PostStatus::PROCESSING_VIDEO)
                        ->lockForUpdate()->find($this->postData->id);

                    if (! $post) {
                        return 'stale';
                    }

                    $decision = app(PostPublicationGuard::class)->inspectPost($post, 'video_processing');
                    if ($decision->blocked) {
                        app(PostPublicationRejectionService::class)
                            ->rejectLockedPost($post, $decision, 'video_processing');

                        return 'blocked';
                    }

                    return 'allowed';
                });

                if ($gateState !== 'allowed') {
                    if ($gateState === 'blocked') {
                        app(PostPublicationRejectionService::class)->notifyAuthor(
                            (int) $this->postData->id,
                            (int) $this->postData->user_id,
                            (string) $this->postData->hash_id,
                        );
                    }

                    $this->cleanupCompressedTempFile();

                    return;
                }

                // Upload compressed video to public disk and update post media
                // Public disk is determined by post media with round robin algorithm
                // and it is not local public folder of the application.

                $videoData = $videoUploadService
                    ->setStorageDisk($postMedia->disk)
                    ->setNamespace(Filesystem::mediaNamespace('posts/videos'))
                    ->upload($videoNewAbsLocalPath);
                $uploadDisk = $postMedia->disk;
                $uploadedPublicPath = $videoData['video_path'];

                $activationState = DB::transaction(function () use ($postMedia, $videoData): string {
                    $post = Post::where('status', PostStatus::PROCESSING_VIDEO)
                        ->lockForUpdate()->find($this->postData->id);

                    if (! $post) {
                        return 'stale';
                    }

                    // Re-check while holding the row lock to cover rule/content changes during upload.
                    $decision = app(PostPublicationGuard::class)->inspectPost($post, 'video_processing');
                    if ($decision->blocked) {
                        app(PostPublicationRejectionService::class)
                            ->rejectLockedPost($post, $decision, 'video_processing');

                        return 'blocked';
                    }

                    $postMedia->source_path = $videoData['video_path'];
                    $postMedia->status = MediaStatus::PROCESSED;
                    $postMedia->save();

                    $post->update(['status' => PostStatus::ACTIVE]);
                    $post->user()->increment('publications_count');

                    return 'activated';
                });

                if ($activationState !== 'activated') {
                    $this->cleanupUploadedPublicFile($uploadDisk, $uploadedPublicPath);
                    $uploadedPublicPath = null;

                    if ($activationState === 'blocked') {
                        app(PostPublicationRejectionService::class)->notifyAuthor(
                            (int) $this->postData->id,
                            (int) $this->postData->user_id,
                            (string) $this->postData->hash_id,
                        );
                    }

                    $this->cleanupCompressedTempFile();

                    return;
                }
                $activated = true;
                $uploadedPublicPath = null;

                if(config('logging.debugging.video_process_logging')) {
                    $fileNewExists = file_exists($videoNewAbsLocalPath) ? 'Yes' : 'No';

                    Log::info("Compressed video with new path: {$videoNewAbsLocalPath} saved. Video new file exists: {$fileNewExists}");
                }

                $fileDeleteService->setStorageDisk('local')->deleteFile($videoTempOldPath);
                $fileDeleteService->setStorageDisk('local')->deleteFile($videoTempNewPath);

                // Broadcast video processed event with updated post media and user id
                // to notify users that video has been processed.

                try {
                    event(new MediaProcessedEvent($postMedia->refresh(), $this->postData->user_id));
                } catch (Exception $e) {
                    Log::error('Failed to broadcast video processed event: ' . $e->getMessage());
                }
            }
        }

        catch (ForbiddenWordIndexUnavailableException $e) {
            Log::warning('Post video publication gate unavailable; post remains non-active.', [
                'post_id' => $this->postData->id,
                'media_type' => 'video',
            ]);

            if (! $activated) {
                $this->cleanupUploadedPublicFile($uploadDisk, $uploadedPublicPath);
            }

            $this->cleanupCompressedTempFile();

            throw $e;
        }

        catch (Exception $e) {
            Log::error('Post video processing failed after 5 attempts. Error: ' . $e->getMessage());

            if (! $activated) {
                $this->cleanupUploadedPublicFile($uploadDisk, $uploadedPublicPath);
            }

            // 清理本次已生成的压缩临时文件（重试会生成新文件，删除无副作用）。
            // 注意：经队列序列化重试的实例会丢失运行时属性，failed() 钩子覆盖不了
            // 所有失败路径，必须在此处直接清理。
            $this->cleanupCompressedTempFile();

            $this->fail($e);
        }
    }

    public function tries(): int
    {
        return 5;
    }

    /**
     * 清理本次生成的压缩临时文件，避免 ffmpeg 产物永久残留在 storage/app/tmp/videos。
     * 兜底：最终失败的清理由本方法在 catch 中完成，进程被杀等极端场景由调度任务
     * system:clear-tmp 每日清理超期文件。
     */
    private function cleanupCompressedTempFile(): void
    {
        if ($this->compressedTempPath) {
            $absPath = storage_local_path($this->compressedTempPath);

            if (file_exists($absPath)) {
                @unlink($absPath);
            }
        }
    }

    private function cleanupUploadedPublicFile(?string $disk, ?string $path): void
    {
        if (! $disk || ! $path) {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (Throwable $exception) {
            Log::warning('Failed to clean up rejected public video upload.', [
                'post_id' => $this->postData->id,
                'media_type' => 'video',
                'exception' => $exception::class,
            ]);
        }
    }
}
