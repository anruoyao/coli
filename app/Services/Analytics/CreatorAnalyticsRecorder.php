<?php

namespace App\Services\Analytics;

use App\Models\CreatorAnalyticsEvent;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatorAnalyticsRecorder
{
    public function recordPost(Post $post, string $eventType, ?int $actorId = null): void
    {
        $this->record($post->user_id, $post->id, $eventType, $actorId);
    }

    public function recordFollow(User $creator, string $eventType, ?int $actorId = null): void
    {
        $this->record($creator->id, null, $eventType, $actorId);
    }

    public function recordProfileView(User $creator, string $deviceId): void
    {
        if ($deviceId === '') {
            return;
        }

        $date = now()->toDateString();
        DB::table('profile_view_events')->insertOrIgnore([
            'user_id' => $creator->id,
            'date' => $date,
            'unique_key' => hash('sha256', $creator->id.'|'.$date.'|'.hash('sha256', $deviceId)),
            'event_at' => now(),
        ]);
    }

    private function record(int $creatorId, ?int $postId, string $eventType, ?int $actorId): void
    {
        CreatorAnalyticsEvent::create([
            'user_id' => $creatorId,
            'post_id' => $postId,
            'actor_id' => $actorId,
            'event_type' => $eventType,
            'unique_key' => hash('sha256', (string) Str::uuid()),
            'event_at' => now(),
        ]);
    }
}
