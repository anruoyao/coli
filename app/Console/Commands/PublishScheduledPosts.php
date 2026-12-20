<?php

namespace App\Console\Commands;

use App\Enums\Post\PostStatus;
use App\Models\Post;
use App\Services\Post\ScheduledPostPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class PublishScheduledPosts extends Command
{
    protected $signature = 'posts:publish-scheduled';

    protected $description = 'Publish posts whose scheduled time has arrived.';

    public function handle(ScheduledPostPublisher $publisher): int
    {
        $lock = Cache::lock('posts:publish-scheduled', 55);
        if (! $lock->get()) {
            $this->info('Scheduled post publishing is already running.');

            return self::SUCCESS;
        }

        $published = 0;

        try {
            Post::query()
                ->where('status', PostStatus::SCHEDULED)
                ->whereNotNull('scheduled_at')
                ->where('scheduled_at', '<=', now())
                ->toBase()->select('id')
                ->orderBy('id')
                ->chunkById(100, function ($posts) use ($publisher, &$published) {
                    foreach ($posts as $post) {
                        if ($publisher->publish((int) $post->id, dueOnly: true)) {
                            $published++;
                        }
                    }
                });
        } finally {
            $lock->release();
        }

        $this->info("Published {$published} scheduled post(s).");

        return self::SUCCESS;
    }
}
