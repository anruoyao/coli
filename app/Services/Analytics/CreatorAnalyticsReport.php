<?php

namespace App\Services\Analytics;

use App\Enums\Post\PostStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreatorAnalyticsReport
{
    public const COUNT_FIELDS = ['views', 'likes', 'comments', 'shares', 'profile_views', 'followers_delta', 'posts_count'];

    public function dashboard(int $creatorId, int $days): array
    {
        return DB::transaction(fn () => $this->report($creatorId, $days, true));
    }

    public function daily(int $creatorId, int $days): array
    {
        return DB::transaction(fn () => $this->report($creatorId, $days, false)['daily']);
    }

    private function report(int $creatorId, int $days, bool $includeDetails): array
    {
        // Use the same calendar as the aggregator. Today is still in progress.
        $end = today()->toImmutable()->subDay();
        $start = $end->subDays($days - 1);
        $priorStart = $start->subDays($days);
        $coveredDates = DB::table('analytics_aggregation_runs')->whereBetween('date', [
            ($includeDetails ? $priorStart : $start)->toDateString(), $end->toDateString(),
        ])->orderBy('date')->pluck('date')->all();

        // An aggregation run is committed with its rows. No run means no data, even
        // if there is an orphaned aggregate. No row after a run means recorded zero.
        $postStats = $coveredDates === [] ? collect() : DB::table('post_stats_daily as stats')
            ->join('posts', 'posts.id', '=', 'stats.post_id')->where('posts.user_id', $creatorId)
            ->whereIn('stats.date', $coveredDates)
            ->selectRaw('stats.date, SUM(stats.views) AS views, SUM(stats.likes) AS likes, SUM(stats.comments) AS comments, SUM(stats.shares) AS shares')
            ->groupBy('stats.date')->get()->keyBy('date');
        $userStats = $coveredDates === [] ? collect() : DB::table('user_stats_daily')->where('user_id', $creatorId)
            ->whereIn('date', $coveredDates)->get(['date', 'profile_views', 'followers_delta', 'posts_count'])->keyBy('date');

        $current = $this->period($start, $end, $coveredDates, $postStats, $userStats);
        if (! $includeDetails) {
            return $current;
        }

        $prior = $this->period($priorStart, $start->subDay(), $coveredDates, $postStats, $userStats);
        $comparable = $current['coverage']['status'] === 'complete' && $prior['coverage']['status'] === 'complete';
        $changes = [];
        foreach ($current['totals'] as $metric => $value) {
            $previous = $prior['totals'][$metric];
            $absolute = $comparable && $value !== null && $previous !== null ? $value - $previous : null;
            $changes[$metric] = [
                'absolute' => $absolute,
                'relative' => $absolute !== null && $previous > 0 ? $absolute / $previous : null,
            ];
        }

        $currentDates = array_values(array_filter($coveredDates, fn (string $date) => $date >= $current['from']));
        [$topPosts, $publicationSlots] = $this->postPerformance($creatorId, $currentDates, $end->getTimezone());
        $followers = 0;
        $growth = [];
        foreach ($current['daily'] as $row) {
            $followers += $row['followers_delta'];
            $growth[] = ['date' => $row['date'], 'net_followers' => $followers, 'daily_delta' => $row['followers_delta'], 'covered' => $row['covered']];
        }

        return $current + [
            'days' => $days,
            'timezone' => $end->getTimezone()->getName(),
            'funnel' => [
                ['label' => 'Impressions', 'value' => $current['totals']['views'] + $current['totals']['profile_views']],
                ['label' => 'Engagements', 'value' => $current['totals']['engagements']],
                ['label' => 'Net followers', 'value' => $current['totals']['followers_delta']],
            ],
            'follower_growth' => $growth,
            'top_posts' => $topPosts,
            'heatmap' => array_map(fn (array $slots) => array_column($slots, 'views'), $publicationSlots),
            'publication_slots' => $publicationSlots,
            'comparison' => $prior + ['comparable' => $comparable, 'changes' => $changes],
        ];
    }

    private function period(CarbonImmutable $start, CarbonImmutable $end, array $coveredDates, Collection $postStats, Collection $userStats): array
    {
        $totals = array_fill_keys(self::COUNT_FIELDS, 0);
        $covered = array_fill_keys($coveredDates, true);
        $missing = [];
        $rows = [];
        for ($date = $start; $date->lte($end); $date = $date->addDay()) {
            $key = $date->toDateString();
            $isCovered = isset($covered[$key]);
            if (! $isCovered) {
                $missing[] = $key;
            }

            $post = $postStats->get($key);
            $user = $userStats->get($key);
            $counts = [
                'views' => (int) ($post->views ?? 0),
                'likes' => (int) ($post->likes ?? 0),
                'comments' => (int) ($post->comments ?? 0),
                'shares' => (int) ($post->shares ?? 0),
                'profile_views' => (int) ($user->profile_views ?? 0),
                'followers_delta' => (int) ($user->followers_delta ?? 0),
                'posts_count' => (int) ($user->posts_count ?? 0),
            ];
            foreach ($counts as $metric => $value) {
                $totals[$metric] += $value;
            }
            $rows[] = ['date' => $key, 'covered' => $isCovered] + $this->withEngagement($counts);
        }

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'totals' => $this->withEngagement($totals),
            'daily' => $rows,
            'coverage' => [
                'status' => $missing === [] ? 'complete' : (count($missing) === count($rows) ? 'unavailable' : 'partial'),
                'covered_days' => count($rows) - count($missing),
                'total_days' => count($rows),
                'missing_days' => $missing,
            ],
        ];
    }

    private function withEngagement(array $counts): array
    {
        $engagements = $counts['likes'] + $counts['comments'] + $counts['shares'];

        return $counts + [
            'engagements' => $engagements,
            'engagement_rate' => $counts['views'] > 0 ? $engagements / $counts['views'] : null,
        ];
    }

    private function postPerformance(int $creatorId, array $dates, \DateTimeZone $timezone): array
    {
        $slots = array_fill(0, 7, array_fill(0, 24, ['views' => 0, 'post_count' => 0]));
        if ($dates === []) {
            return [[], $slots];
        }

        // Rank narrow numeric rows, then load titles and content only for the ten displayed posts.
        $performance = DB::table('posts')->join('post_stats_daily as stats', 'stats.post_id', '=', 'posts.id')
            ->where('posts.user_id', $creatorId)->whereIn('posts.status', [PostStatus::ACTIVE, PostStatus::PUBLISHED])
            ->whereIn('stats.date', $dates)
            ->select('posts.id', 'posts.published_at', 'posts.created_at')
            ->selectRaw('SUM(stats.views) AS views, SUM(stats.likes + stats.comments + stats.shares) AS engagements, MAX(stats.date) AS last_date')
            ->groupBy('posts.id', 'posts.published_at', 'posts.created_at')
            ->orderByDesc('views')->orderByDesc('engagements')->orderBy('posts.id')->cursor();
        $ranked = [];
        foreach ($performance as $post) {
            $views = (int) $post->views;
            $engagements = (int) $post->engagements;
            if (count($ranked) < 10 && ($views > 0 || $engagements > 0)) {
                $ranked[] = ['id' => (int) $post->id, 'views' => $views, 'engagement' => $engagements];
            }

            if ($timestamp = $post->published_at ?? $post->created_at) {
                $publishedAt = CarbonImmutable::parse($timestamp, $timezone);
                // Backfills can write empty post rows for days before a post existed.
                if ($publishedAt->toDateString() <= $post->last_date) {
                    $slot = &$slots[$publishedAt->dayOfWeekIso - 1][$publishedAt->hour];
                    $slot['views'] += $views;
                    $slot['post_count']++;
                    unset($slot);
                }
            }
        }

        $postText = DB::table('posts')->where('user_id', $creatorId)->whereIn('id', array_column($ranked, 'id'))
            ->get(['id', 'title', 'content'])->keyBy('id');
        $topPosts = array_map(function (array $row) use ($postText) {
            $post = $postText->get($row['id']);
            $plain = fn ($value) => Str::squish(html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $title = $plain($post->title ?? '') ?: $plain($post->content ?? '');

            return $row + [
                'hash_id' => encode_id($row['id']),
                'title' => $title === '' ? 'Untitled post' : Str::limit($title, 140),
                'untitled' => $title === '',
            ];
        }, $ranked);

        return [$topPosts, $slots];
    }
}
