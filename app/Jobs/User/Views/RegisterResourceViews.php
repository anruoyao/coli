<?php

namespace App\Jobs\User\Views;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class RegisterResourceViews implements ShouldQueue
{
    use Queueable;

    private array $views;

    private string $deviceId;

    private string $occurredAt;

    /**
     * Create a new job instance.
     */
    public function __construct(array $views = [], string $deviceId = '', string $occurredAt = '')
    {
        $this->views = $views;
        $this->deviceId = $deviceId;
        $this->occurredAt = $occurredAt ?: now()->toIso8601String();
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        if(! empty($this->views)) {
            foreach($this->views as $resourceModelName => $idsArr) {
                
                $resourceModel = app()->make($resourceModelName);
                
                if ($resourceModelName === \App\Models\Post::class && $this->deviceId !== '') {
                    foreach ($idsArr as $postId) {
                        $occurredAt = \Illuminate\Support\Carbon::parse($this->occurredAt);
                        $uniqueKey = hash('sha256', $postId.'|'.$occurredAt->toDateString().'|'.hash('sha256', $this->deviceId));
                        DB::transaction(function () use ($resourceModel, $postId, $occurredAt, $uniqueKey) {
                            $inserted = DB::table('post_view_events')->insertOrIgnore([
                                'post_id' => $postId,
                                'date' => $occurredAt->toDateString(),
                                'unique_key' => $uniqueKey,
                                'event_at' => $occurredAt,
                            ]);
                            if ($inserted === 1) {
                                $resourceModel::whereKey($postId)->increment('views_count');
                            }
                        }, 3);
                    }
                } else {
                    $resourceModel::whereIn('id', $idsArr)->increment('views_count');
                }
            }
        }
    }
}
