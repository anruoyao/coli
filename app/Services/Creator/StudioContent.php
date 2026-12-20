<?php

namespace App\Services\Creator;

use App\Database\Configs\Table;
use App\Enums\Post\PostStatus;
use App\Enums\Post\PostType;
use App\Enums\User\FollowStatus;
use App\Models\Post;
use App\Models\PostDraft;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

class StudioContent
{
    private const LIBRARY_PAGE_SIZE = 20;
    private const CALENDAR_PAGE_SIZE = 100;

    private const PUBLISHED = [PostStatus::ACTIVE, PostStatus::PUBLISHED];
    private const VISIBLE = [...self::PUBLISHED, PostStatus::SCHEDULED, PostStatus::DRAFT];

    public function summary(User $user): array
    {
        $counts = $this->ownedPosts($user)->whereIn('status', self::VISIBLE)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $upcoming = $this->withItemCounts($user->posts()->getQuery()->excludeAds())
            ->where('status', PostStatus::SCHEDULED)->whereNotNull('scheduled_at')
            ->orderBy('scheduled_at')->orderBy('id')->limit(4)->get();

        return [
            'account' => ['name' => trim($user->name), 'username' => $user->username, 'avatar_url' => $user->avatar_url],
            'counts' => [
                'published' => (int) $counts->get(PostStatus::ACTIVE->value) + (int) $counts->get(PostStatus::PUBLISHED->value),
                'scheduled' => (int) $counts->get(PostStatus::SCHEDULED->value),
                'drafts' => (int) $counts->get(PostStatus::DRAFT->value) + $this->standaloneDrafts($user)->count(),
                'followers' => $user->followers()->where('status', FollowStatus::FOLLOWING)->count(),
            ],
            'upcoming' => $upcoming->map(fn (Post $post) => $this->postItem($post))->all(),
        ];
    }

    public function library(User $user, string $stage, string $term, string $sort, int $page): array
    {
        return $this->page($user, $this->locators($user, $stage, $term), $page, $sort);
    }

    public function calendar(User $user, Carbon $month, int $page, ?Carbon $day = null): array
    {
        // Other timeline writes store unzoned DB timestamps in PHP's default timezone.
        $zone = date_default_timezone_get();
        $locators = $this->locators($user, 'all', bounds: [
            $month->copy()->setTimezone($zone),
            $month->copy()->addMonth()->startOfMonth()->setTimezone($zone),
        ]);
        $counts = $this->dayCounts($locators, $month, $zone);
        $date = $day?->toDateString();
        if ($day !== null) {
            $locators = $this->locators($user, 'all', bounds: [
                $day->copy()->setTimezone($zone),
                $day->copy()->addDay()->startOfDay()->setTimezone($zone),
            ]);
        }

        $result = $this->page($user, $locators, $page, 'oldest', calendar: true,
            total: $date === null ? array_sum($counts) : ($counts[$date] ?? 0));
        $result['meta'] += ['month' => $month->format('Y-m'), 'timezone' => $this->timezone(), 'date' => $date, 'day_counts' => (object) $counts];

        return $result;
    }

    public function postItem(Post $post, ?PostDraft $snapshot = null, bool $canResume = false, ?Carbon $timestamp = null): array
    {
        $draft = $post->status === PostStatus::DRAFT;
        $scheduled = $post->status === PostStatus::SCHEDULED;
        $kind = $draft ? 'draft' : ($scheduled ? 'scheduled' : 'published');
        $scheduledAt = $scheduled ? $post->scheduled_at?->copy()->setTimezone($this->timezone()) : null;
        $timestamp ??= match ($kind) {
            'draft' => $this->date($post->getRawOriginal('updated_at') ?? $post->getRawOriginal('created_at')),
            'scheduled' => $scheduledAt,
            default => $this->date($post->getRawOriginal('published_at') ?? $post->getRawOriginal('created_at')),
        };

        return $this->item($post->id, $kind, $timestamp) + [
            'title' => $this->preview($snapshot?->payload['title'] ?? null) ?: ($this->preview($post->title) ?: null),
            'excerpt' => $this->preview($snapshot?->payload['content'] ?? $post->content),
            'type' => $this->type($post->getRawOriginal('type')),
            'scheduled_at' => $scheduledAt?->toIso8601String(),
            'hash_id' => $post->hash_id,
            'draft_key' => $snapshot?->key,
            'draft_source' => $draft ? 'composer' : null,
            'media_count' => (int) $post->media_count,
            'views' => max(0, (int) $post->getRawOriginal('views_count')),
            'likes' => (int) $post->likes_count,
            'comments' => max(0, (int) $post->comments_count),
            'url' => $post->status === PostStatus::ACTIVE ? '/publication/'.$post->hash_id : null,
            'can_edit' => $scheduled || $post->status === PostStatus::ACTIVE,
            'can_resume' => $draft && $canResume,
            'can_reschedule' => $scheduled,
            'can_cancel' => $scheduled,
            'can_publish' => $scheduled,
            'due' => $scheduledAt !== null && $scheduledAt->lte(now()),
        ];
    }

    public function withItemCounts(EloquentBuilder $posts): EloquentBuilder
    {
        return $posts->withCount('media')->withSum([
            'reactions as likes_count' => fn ($reactions) => $reactions->where('unified_id', '2764-fe0f'),
        ], 'reactions_count');
    }

    public function timezone(): string
    {
        return config('app.timezone') ?: date_default_timezone_get();
    }

    private function page(User $user, Builder $locators, int $page, string $sort, bool $calendar = false, ?int $total = null): array
    {
        $query = DB::query()->fromSub($locators, 'studio_items');
        if ($sort === 'views') {
            $query->orderByDesc('view_count');
        }
        $direction = $sort === 'oldest' ? 'asc' : 'desc';
        $items = $query->orderBy($calendar ? 'item_at' : 'activity_at', $direction)
            ->orderBy('row_id', $direction)->orderBy('source')
            ->paginate($calendar ? self::CALENDAR_PAGE_SIZE : self::LIBRARY_PAGE_SIZE, ['*'], 'page', $page, $total);

        return [
            'data' => $this->hydrate($user, $items->getCollection()),
            'meta' => ['current_page' => $items->currentPage(), 'last_page' => $items->lastPage(), 'total' => $items->total()],
        ];
    }

    private function dayCounts(Builder $locators, Carbon $month, string $storageZone): array
    {
        // Compute civil-day boundaries in PHP: this works without SQL timezone tables and handles DST.
        $cases = $bindings = [];
        $end = $month->copy()->addMonth()->startOfMonth();
        for ($date = $month->copy(); $date->lt($end); $date->addDay()->startOfDay()) {
            $cases[] = 'WHEN item_at < ? THEN ?';
            $bindings[] = $date->copy()->addDay()->startOfDay()->setTimezone($storageZone);
            $bindings[] = $date->toDateString();
        }
        $days = DB::query()->fromSub($locators, 'month_items')
            ->selectRaw('CASE '.implode(' ', $cases).' END as day_key', $bindings);

        return DB::query()->fromSub($days, 'calendar_days')->selectRaw('day_key, count(*) as total')
            ->groupBy('day_key')->orderBy('day_key')->pluck('total', 'day_key')->map(fn ($count) => (int) $count)->all();
    }

    private function locators(User $user, string $stage, string $term = '', ?array $bounds = null): Builder
    {
        // Only paginate IDs, status, and dates. The page's previews/counters are loaded once per source.
        $posts = $this->ownedPosts($user)->whereIn('posts.status', match ($stage) {
            'published' => self::PUBLISHED,
            'scheduled' => [PostStatus::SCHEDULED],
            'drafts' => [PostStatus::DRAFT],
            default => self::VISIBLE,
        });

        $includeDrafts = in_array($stage, ['all', 'drafts'], true);
        $posts->selectRaw("'post' as source, posts.id as row_id, posts.status, posts.views_count as view_count");
        if ($includeDrafts) {
            // Prefer the snapshot the existing composer can actually resume, then the newest linked snapshot.
            $latest = DB::table(Table::POST_DRAFTS.' as d')->select('d.id')
                ->whereColumn('d.user_id', 'posts.user_id')->whereColumn('d.post_id', 'posts.id')
                ->orderByRaw('CASE WHEN '.$posts->getGrammar()->wrap('d.key').' = ? THEN 0 ELSE 1 END', [(string) $user->id])
                ->orderByDesc('d.updated_at')->orderByDesc('d.id')->limit(1);

            $posts->leftJoin(Table::POST_DRAFTS.' as snapshot', fn (JoinClause $join) => $join
                ->where('posts.status', PostStatus::DRAFT)->where('snapshot.id', '=', $latest));
            $posts->addSelect('snapshot.id as snapshot_id');
        } else {
            $posts->selectRaw('NULL as snapshot_id');
        }

        $publishedAt = 'COALESCE(posts.published_at, posts.created_at)';
        $draftUpdatedAt = 'COALESCE(posts.updated_at, posts.created_at)';
        $draftAt = $includeDrafts
            ? "CASE WHEN snapshot.updated_at > {$draftUpdatedAt} THEN snapshot.updated_at ELSE COALESCE({$draftUpdatedAt}, snapshot.updated_at) END"
            : $draftUpdatedAt;
        $scheduled = PostStatus::SCHEDULED->value;
        $draft = PostStatus::DRAFT->value;
        $posts->selectRaw("CASE posts.status WHEN ? THEN posts.scheduled_at WHEN ? THEN {$draftAt} ELSE {$publishedAt} END as item_at", [$scheduled, $draft]);
        $posts->selectRaw("CASE posts.status WHEN ? THEN posts.created_at WHEN ? THEN {$draftAt} ELSE {$publishedAt} END as activity_at", [$scheduled, $draft]);

        if ($term !== '') {
            $fields = ['posts.title', 'posts.content'];
            if ($includeDrafts) {
                array_push($fields, 'snapshot.payload->title', 'snapshot.payload->content');
            }
            $this->search($posts, $term, $fields);
        }
        if ($bounds !== null) {
            $posts->where(function (Builder $query) use ($bounds, $draftAt, $draft, $scheduled) {
                $query->where(fn (Builder $query) => $query->where('posts.status', $scheduled)
                    ->where('posts.scheduled_at', '>=', $bounds[0])->where('posts.scheduled_at', '<', $bounds[1]))
                    ->orWhere(fn (Builder $query) => $query->where('posts.status', $draft)
                        ->whereRaw("({$draftAt}) >= ? AND ({$draftAt}) < ?", $bounds))
                    ->orWhere(fn (Builder $query) => $query->whereIn('posts.status', self::PUBLISHED)
                        ->where(fn (Builder $query) => $query
                            ->where(fn (Builder $query) => $query->where('posts.published_at', '>=', $bounds[0])->where('posts.published_at', '<', $bounds[1]))
                            ->orWhere(fn (Builder $query) => $query->whereNull('posts.published_at')
                                ->where('posts.created_at', '>=', $bounds[0])->where('posts.created_at', '<', $bounds[1]))));
            });
        }

        if (! $includeDrafts) {
            return $posts;
        }

        // Attached snapshots of scheduled, published or removed posts are stale composer autosaves, not separate drafts.
        $snapshots = $this->standaloneDrafts($user)->selectRaw("'cloud' as source, id as row_id, 'draft' as status, 0 as view_count, id as snapshot_id, updated_at as item_at, updated_at as activity_at");
        if ($term !== '') {
            $this->search($snapshots, $term, ['payload->title', 'payload->content']);
        }
        if ($bounds !== null) {
            $snapshots->where('updated_at', '>=', $bounds[0])->where('updated_at', '<', $bounds[1]);
        }

        return $posts->unionAll($snapshots);
    }

    private function ownedPosts(User $user): Builder
    {
        return DB::table(Table::POSTS)->where('posts.user_id', $user->id)->whereNull('posts.ad_id');
    }

    private function standaloneDrafts(User $user): Builder
    {
        return DB::table(Table::POST_DRAFTS)->where('user_id', $user->id)->whereNull('post_id');
    }

    private function search(Builder $query, string $term, array $fields): void
    {
        // Keep SQL wildcard characters literal and let the installed grammar compile JSON paths.
        $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        $query->where(function (Builder $query) use ($fields, $pattern) {
            foreach ($fields as $field) {
                $column = $query->getGrammar()->wrap($field);
                // MySQL JSON_UNQUOTE uses a binary collation; normalize both sides
                // so autosaved titles and content search like ordinary post text.
                $query->orWhereRaw("LOWER({$column}) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            }
        });
    }

    private function hydrate(User $user, Collection $rows): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $postIds = $rows->where('source', 'post')->pluck('row_id');
        $posts = $postIds->isEmpty() ? collect() : $this->withItemCounts($user->posts()->getQuery()->excludeAds())
            ->whereIn('status', self::VISIBLE)->whereKey($postIds->all())->get()->keyBy('id');
        $snapshotIds = $rows->pluck('snapshot_id')->filter()->unique();
        $snapshots = $snapshotIds->isEmpty() ? collect() : PostDraft::query()->where('user_id', $user->id)
            ->whereKey($snapshotIds->all())->get()->keyBy('id');
        $composerId = $primarySnapshot = null;
        if ($rows->contains('status', PostStatus::DRAFT->value)) {
            // The editor opens one server post and restores by its fixed autosave key, not by a selected Studio row.
            $composerId = $user->getDraftPost()?->id;
            $key = (string) $user->id;
            $primarySnapshot = $snapshots->first(fn (PostDraft $snapshot) => $snapshot->key === $key)
                ?? PostDraft::query()->where('user_id', $user->id)->where('key', $key)->first(['id', 'key']);
            if ($primarySnapshot?->key !== $key) {
                $primarySnapshot = null;
            }
        }

        return $rows->map(function (stdClass $row) use ($posts, $snapshots, $composerId, $primarySnapshot) {
            $snapshot = $snapshots->get($row->snapshot_id);
            $timestamp = $this->date($row->item_at);
            if ($row->source === 'cloud') {
                return $snapshot && $snapshot->post_id === null
                    ? $this->cloudItem($snapshot, $timestamp, $snapshot->id === $primarySnapshot?->id)
                    : null;
            }

            $post = $posts->get($row->row_id);
            if (! $post || $post->status->value !== $row->status) {
                return null;
            }
            if ($snapshot && ($snapshot->post_id !== $post->id || $post->status !== PostStatus::DRAFT)) {
                $snapshot = null;
            }
            $canResume = $post->id === $composerId && ($primarySnapshot ? $snapshot?->id === $primarySnapshot->id : $snapshot === null);

            return $this->postItem($post, $snapshot, $canResume, $timestamp);
        })->filter()->values()->all();
    }

    private function cloudItem(PostDraft $draft, ?Carbon $timestamp, bool $canResume): array
    {
        $media = data_get($draft->payload, 'relations.media');

        return $this->item('draft-'.$draft->id, 'draft', $timestamp) + [
            'title' => $this->preview($draft->payload['title'] ?? null) ?: null,
            'excerpt' => $this->preview($draft->payload['content'] ?? null),
            'type' => $this->type($draft->payload['type'] ?? null),
            'scheduled_at' => null,
            'hash_id' => null,
            'draft_key' => $draft->key,
            'draft_source' => 'cloud',
            'media_count' => is_array($media) ? count($media) : 0,
            'views' => 0,
            'likes' => 0,
            'comments' => 0,
            'url' => null,
            'can_edit' => false,
            'can_resume' => $canResume,
            'can_reschedule' => false,
            'can_cancel' => false,
            'can_publish' => false,
            'due' => false,
        ];
    }

    private function item(int|string $id, string $kind, ?Carbon $timestamp): array
    {
        return [
            'id' => $id,
            'kind' => $kind,
            'date' => $timestamp?->toDateString() ?? now($this->timezone())->toDateString(),
            'timestamp' => $timestamp?->toIso8601String(),
        ];
    }

    private function date(?string $stored): ?Carbon
    {
        return $stored ? Carbon::parse($stored, date_default_timezone_get())->setTimezone($this->timezone()) : null;
    }

    private function type(mixed $value): ?string
    {
        return is_string($value) ? PostType::tryFrom($value)?->value : null;
    }

    private function preview(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        return Str::limit(Str::squish(strip_tags(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'))), 180);
    }
}
