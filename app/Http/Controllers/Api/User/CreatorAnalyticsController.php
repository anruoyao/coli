<?php

namespace App\Http\Controllers\Api\User;

use App\Enums\Post\PostStatus;
use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAudit;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CreatorAnalyticsController extends Controller
{
    use SupportsApiResponses;

    public function index(Request $request)
    {
        $days = $request->integer('days', 7);
        abort_unless(in_array($days, [7, 30], true), 422);

        return $this->responseSuccess(['data' => $this->dashboardData((int) $request->user()->id, $days)]);
    }

    public function export(Request $request): StreamedResponse
    {
        $days = $request->integer('days', 30);
        abort_unless(in_array($days, [7, 30], true), 422);
        $data = $this->dashboardData((int) $request->user()->id, $days);
        AdminAudit::record('creator_analytics', 'exported', 'user', (int) $request->user()->id, ['days' => $days]);

        return response()->streamDownload(function () use ($data) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['date', 'views', 'likes', 'comments', 'shares', 'profile_views', 'followers_delta', 'posts_count'], escape: '');
            foreach ($data['daily'] as $row) {
                fputcsv($output, [
                    $row['date'], $row['views'], $row['likes'], $row['comments'], $row['shares'],
                    $row['profile_views'], $row['followers_delta'], $row['posts_count'],
                ], escape: '');
            }
            fclose($output);
        }, 'creator-analytics.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function dashboardData(int $creatorId, int $days): array
    {
        $end = today()->subDay();
        $start = $end->copy()->subDays($days - 1);
        $dailyStats = DB::table('post_stats_daily')->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('post_id', DB::table('posts')->select('id')->where('user_id', $creatorId))
            ->selectRaw('date, SUM(views) AS views, SUM(likes) AS likes, SUM(comments) AS comments, SUM(shares) AS shares')
            ->groupBy('date')->get()->keyBy('date');
        $userStats = DB::table('user_stats_daily')->where('user_id', $creatorId)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])->get()->keyBy('date');

        $daily = [];
        $followerGrowth = [];
        $cumulativeFollowers = 0;
        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $key = $date->toDateString();
            $post = $dailyStats->get($key);
            $user = $userStats->get($key);
            $followersDelta = (int) ($user->followers_delta ?? 0);
            $cumulativeFollowers += $followersDelta;
            $daily[] = [
                'date' => $key,
                'views' => (int) ($post->views ?? 0),
                'likes' => (int) ($post->likes ?? 0),
                'comments' => (int) ($post->comments ?? 0),
                'shares' => (int) ($post->shares ?? 0),
                'profile_views' => (int) ($user->profile_views ?? 0),
                'followers_delta' => $followersDelta,
                'posts_count' => (int) ($user->posts_count ?? 0),
            ];
            $followerGrowth[] = ['date' => $key, 'net_followers' => $cumulativeFollowers, 'daily_delta' => $followersDelta];
        }

        $totals = collect($daily)->reduce(function (array $totals, array $row) {
            foreach (['views', 'likes', 'comments', 'shares', 'profile_views', 'followers_delta', 'posts_count'] as $key) {
                $totals[$key] += $row[$key];
            }

            return $totals;
        }, array_fill_keys(['views', 'likes', 'comments', 'shares', 'profile_views', 'followers_delta', 'posts_count'], 0));

        $topPosts = DB::table('post_stats_daily as stats')->join('posts', 'posts.id', '=', 'stats.post_id')
            ->where('posts.user_id', $creatorId)->whereIn('posts.status', [PostStatus::ACTIVE, PostStatus::PUBLISHED])
            ->whereBetween('stats.date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('posts.id, posts.title, posts.content, SUM(stats.views) AS views, SUM(stats.likes) AS likes, SUM(stats.comments) AS comments, SUM(stats.shares) AS shares')
            ->groupBy('posts.id', 'posts.title', 'posts.content')->orderByDesc('views')->limit(10)->get()
            ->map(fn ($post) => [
                'id' => (int) $post->id,
                'title' => trim(strip_tags((string) ($post->title ?: $post->content))) ?: 'Untitled post',
                'views' => (int) $post->views,
                'engagement' => (int) $post->likes + (int) $post->comments + (int) $post->shares,
            ])->values();

        $heatmap = array_fill(0, 7, array_fill(0, 24, 0));
        $postPerformance = DB::table('post_stats_daily as stats')->join('posts', 'posts.id', '=', 'stats.post_id')
            ->where('posts.user_id', $creatorId)->whereIn('posts.status', [PostStatus::ACTIVE, PostStatus::PUBLISHED])
            ->whereBetween('stats.date', [$start->toDateString(), $end->toDateString()])
            ->select('posts.id', 'posts.created_at')->selectRaw('SUM(stats.views) AS views')
            ->groupBy('posts.id', 'posts.created_at')->get();
        foreach ($postPerformance as $post) {
            $publishedAt = Carbon::parse($post->created_at);
            $heatmap[$publishedAt->dayOfWeekIso - 1][$publishedAt->hour] += (int) $post->views;
        }

        return [
            'days' => $days,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'totals' => $totals,
            'funnel' => [
                ['label' => 'Impressions', 'value' => $totals['views'] + $totals['profile_views']],
                ['label' => 'Engagements', 'value' => $totals['likes'] + $totals['comments'] + $totals['shares']],
                ['label' => 'Net followers', 'value' => $totals['followers_delta']],
            ],
            'daily' => $daily,
            'follower_growth' => $followerGrowth,
            'top_posts' => $topPosts,
            'heatmap' => $heatmap,
        ];
    }
}
