<?php

namespace App\Services\Admin;

use App\Enums\Payment\PaymentStatus;
use App\Enums\Post\PostStatus;
use App\Models\Cashout;
use App\Models\Post;
use App\Services\User\PresenceService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class AdminDashboard
{
    public function __construct(private ModerationQueue $moderation, private SystemHealth $system) {}

    public function metrics(int $days, bool $includeFinance): array
    {
        $today = today();
        $start = $today->copy()->subDays($days - 1);
        $compute = fn () => $this->aggregate($start, $today, $includeFinance);
        try {
            $metrics = Cache::remember('admin:dashboard:'.$start->toDateString().':'.$days.':'.(int) $includeFinance, 60, $compute);
        } catch (Throwable) {
            $metrics = $compute();
        }
        $queues = $this->system->queues();

        return $metrics + [
            'online' => app(PresenceService::class)->onlineCounts(),
            'moderation' => $this->moderation->counts(),
            'withdrawals' => $includeFinance ? Cashout::pending()->count() : null,
            'backlog' => $queues->contains(fn ($queue) => $queue['waiting'] === null) ? null : $queues->sum('waiting'),
            'failed' => $this->system->probe(fn () => $this->system->failedJobs()?->count()),
        ];
    }

    private function aggregate(Carbon $start, Carbon $today, bool $includeFinance): array
    {
        $todayKey = $today->toDateString();
        $activity = DB::table('user_activity_days')->whereBetween('day', [$start->toDateString(), $todayKey])->select('day', 'user_id');
        $lastActivity = DB::table('users')->where('last_active', '>=', $start->toDateTimeString())
            ->where('last_active', '<', $today->copy()->addDay()->toDateTimeString())
            ->selectRaw('DATE(last_active) AS day, id AS user_id');
        $sessions = DB::table('presence_sessions')->where('last_seen_at', '>=', $start)
            ->where('last_seen_at', '<', $today->copy()->addDay())->selectRaw('DATE(last_seen_at) AS day, user_id');
        $active = DB::query()->fromSub($activity->union($lastActivity)->union($sessions), 'activity')
            ->selectRaw('day, COUNT(*) AS total')->groupBy('day')->pluck('total', 'day');
        $new = $this->perDay(DB::table('users'), $start);
        $posts = $this->perDay(Post::active()->excludeAds()->toBase(), $start);
        $comments = $this->perDay(DB::table('comments'), $start);
        $payments = $includeFinance ? DB::table('payments')->where('status', PaymentStatus::COMPLETED)
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) AS day, currency, SUM(CAST(amount AS DECIMAL(24, 6))) AS total')
            ->groupByRaw('DATE(created_at), currency')->orderBy('currency')->get()->groupBy('day') : collect();

        $series = [];
        for ($date = $start->copy(); $date->lte($today); $date->addDay()) {
            $key = $date->toDateString();
            $series[$key] = [
                'dau' => (int) ($active[$key] ?? 0), 'new' => (int) ($new[$key] ?? 0),
                'posts' => (int) ($posts[$key] ?? 0), 'comments' => (int) ($comments[$key] ?? 0),
                'payments' => collect($payments->get($key, []))->pluck('total', 'currency')->all(),
            ];
        }

        $cohort = DB::table('users')->where('created_at', '>=', $start);
        $published = DB::table('posts')->whereColumn('posts.user_id', 'users.id')
            ->whereColumn('posts.created_at', '>=', 'users.created_at')->whereNull('posts.ad_id')->where('posts.status', PostStatus::ACTIVE);
        $authors = (clone $cohort)->whereExists(clone $published);
        $engagedPosts = (clone $published)->where(fn ($query) => $query
            ->whereExists(fn ($comment) => $comment->from('comments')->whereColumn('comments.post_id', 'posts.id')->whereColumn('comments.user_id', '!=', 'posts.user_id'))
            ->orWhereExists(fn ($reaction) => $reaction->from('reactions')->whereColumn('reactable_id', 'posts.id')
                ->where('reactable_type', (new Post())->getMorphClass())
                ->whereRaw('reactions_count > CASE WHEN JSON_CONTAINS(users, CAST(posts.user_id AS JSON)) THEN 1 ELSE 0 END')));

        return [
            'series' => $series, 'today' => $series[$todayKey],
            'cohort' => ['Registered' => $cohort->count(), 'Published' => $authors->count(), 'Received interaction' => (clone $cohort)->whereExists($engagedPosts)->count()],
        ];
    }

    private function perDay(Builder $query, Carbon $from)
    {
        return $query->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) AS day, COUNT(*) AS total')->groupByRaw('DATE(created_at)')->pluck('total', 'day');
    }
}
