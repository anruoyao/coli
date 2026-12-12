<?php

namespace App\Services\Analytics;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CreatorAnalyticsAggregator
{
    public function aggregate(string $date): array
    {
        $day = Carbon::parse($date)->toDateString();
        $start = Carbon::parse($day)->startOfDay();
        $end = $start->copy()->addDay();

        return DB::transaction(function () use ($day, $start, $end) {
            $posts = DB::table('posts')
                ->whereIn('status', ['active', 'published'])
                ->select('id', 'user_id')
                ->orderBy('id')->get();
            $views = DB::table('post_view_events')->where('date', $day)
                ->selectRaw('post_id, COUNT(*) AS total')->groupBy('post_id')->pluck('total', 'post_id');
            $comments = DB::table('comments')->where('created_at', '>=', $start)->where('created_at', '<', $end)
                ->selectRaw('post_id, COUNT(*) AS total')->groupBy('post_id')->pluck('total', 'post_id');
            $events = DB::table('creator_analytics_events')->where('event_at', '>=', $start)->where('event_at', '<', $end)
                ->whereNotNull('post_id')->selectRaw('post_id, event_type, COUNT(*) AS total')
                ->groupBy('post_id', 'event_type')->get()->groupBy('post_id');

            $postRows = [];
            $creatorIds = [];
            foreach ($posts as $post) {
                $creatorIds[$post->user_id] = true;
                $postEvents = $events->get($post->id, collect())->keyBy('event_type');
                $postRows[] = [
                    'post_id' => $post->id,
                    'date' => $day,
                    'views' => (int) ($views[$post->id] ?? 0),
                    'likes' => (int) ($postEvents->get('like')->total ?? 0),
                    'comments' => (int) ($comments[$post->id] ?? 0),
                    'shares' => (int) ($postEvents->get('share')->total ?? 0),
                    'unique_key' => hash('sha256', 'post:'.$post->id.':'.$day),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $profileViews = DB::table('profile_view_events')->where('date', $day)
                ->selectRaw('user_id, COUNT(*) AS total')->groupBy('user_id')->pluck('total', 'user_id');
            $followEvents = DB::table('creator_analytics_events')->where('event_at', '>=', $start)->where('event_at', '<', $end)
                ->whereIn('event_type', ['follow', 'unfollow'])
                ->selectRaw("user_id, SUM(CASE WHEN event_type = 'follow' THEN 1 ELSE -1 END) AS total")
                ->groupBy('user_id')->pluck('total', 'user_id');
            $postsCreated = DB::table('posts')->where('created_at', '>=', $start)->where('created_at', '<', $end)
                ->whereIn('status', ['active', 'published'])->selectRaw('user_id, COUNT(*) AS total')
                ->groupBy('user_id')->pluck('total', 'user_id');

            foreach ($profileViews->keys()->merge($followEvents->keys())->merge($postsCreated->keys()) as $creatorId) {
                $creatorIds[$creatorId] = true;
            }

            $userRows = [];
            foreach (array_keys($creatorIds) as $creatorId) {
                $userRows[] = [
                    'user_id' => $creatorId,
                    'date' => $day,
                    'profile_views' => (int) ($profileViews[$creatorId] ?? 0),
                    'followers_delta' => (int) ($followEvents[$creatorId] ?? 0),
                    'posts_count' => (int) ($postsCreated[$creatorId] ?? 0),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($postRows !== []) {
                DB::table('post_stats_daily')->upsert($postRows, ['post_id', 'date'], [
                    'views', 'likes', 'comments', 'shares', 'unique_key', 'updated_at',
                ]);
            }
            if ($userRows !== []) {
                DB::table('user_stats_daily')->upsert($userRows, ['user_id', 'date'], [
                    'profile_views', 'followers_delta', 'posts_count', 'updated_at',
                ]);
            }

            DB::table('analytics_aggregation_runs')->updateOrInsert(
                ['date' => $day],
                ['aggregated_at' => now(), 'post_rows' => count($postRows), 'user_rows' => count($userRows)]
            );

            return ['date' => $day, 'post_rows' => count($postRows), 'user_rows' => count($userRows)];
        }, 3);
    }
}
