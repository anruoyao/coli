<?php

namespace App\Services\Search;

use App\Database\Configs\Table;
use App\Enums\Collection\CollectionVisibility;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Media\MediaVisibility;
use App\Enums\Post\ContentRating;
use App\Enums\User\UserStatus;
use App\Models\Collection;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SearchService
{
    private const RESULTS_PER_PAGE = 20;
    private const TYPES = ['posts', 'users', 'tags', 'collections'];

    public function search(Request $request, array $filters): array
    {
        $query = trim(normalize_nls($filters['q']));
        $page = $filters['page'];
        $candidateLimit = $page * self::RESULTS_PER_PAGE + 1;
        $types = $filters['type'] === 'all' ? self::TYPES : [$filters['type']];
        $results = collect();

        foreach ($types as $type) {
            $results = $results->concat($this->searchType($type, $query, $request, $filters, $candidateLimit));
        }

        $results = $filters['sort'] === 'latest'
            ? $results->sortByDesc(fn (array $item) => [$item['created_at']?->timestamp ?? 0, $item['id']])
            : $results->sortByDesc(fn (array $item) => [$item['score'], $item['id']]);

        $offset = ($page - 1) * self::RESULTS_PER_PAGE;
        $items = $results->slice($offset, self::RESULTS_PER_PAGE)->values();

        return [
            'items' => $items,
            'meta' => [
                'current_page' => $page,
                'per_page' => self::RESULTS_PER_PAGE,
                'has_more' => $results->count() > $offset + self::RESULTS_PER_PAGE,
            ],
        ];
    }

    public function suggest(Request $request, string $query): SupportCollection
    {
        $filters = [
            'type' => 'all',
            'sort' => 'relevance',
            'time' => 'any',
            'engagement' => 'any',
            'nsfw' => false,
        ];

        return collect(self::TYPES)
            ->flatMap(fn (string $type) => $this->searchType($type, trim(normalize_nls($query)), $request, $filters, 8))
            ->sortByDesc('score')
            ->take(8)
            ->values();
    }

    private function searchType(string $type, string $query, Request $request, array $filters, int $limit): SupportCollection
    {
        return match ($type) {
            'posts' => $this->searchPosts($query, $request, $filters, $limit),
            'users' => $this->searchUsers($query, $request, $filters, $limit),
            'tags' => $this->searchTags($query, $request, $filters, $limit),
            'collections' => $this->searchCollections($query, $request, $filters, $limit),
            default => collect(),
        };
    }

    private function searchPosts(string $term, Request $request, array $filters, int $limit): SupportCollection
    {
        $viewer = $this->viewer($request);
        $query = Post::query()
            ->select([
                'id', 'user_id', 'title', 'content', 'type', 'content_rating', 'created_at',
                'views_count', 'comments_count', 'shares_count', 'bookmarks_count', 'quotes_count',
            ])
            ->active()
            ->excludeAds()
            ->whereHas('user', fn (Builder $user) => $user->where('status', UserStatus::ACTIVE))
            ->visibleContent($request)
            ->with([
                'user:id,first_name,last_name,username,avatar,verified',
                'media' => fn ($media) => $media
                    ->where('type', MediaType::IMAGE)
                    ->where('status', MediaStatus::PROCESSED)
                    ->where('visibility', MediaVisibility::VISIBLE)
                    ->orderBy('order')
                    ->limit(1),
            ]);

        $this->excludeBlockedAuthors($query, $viewer);
        $this->applySearchTerm($query, $term, ['title', 'content'], ['title', 'content']);
        $this->applyTimeFilter($query, $filters['time']);

        if (! $filters['nsfw']) {
            $query->where('content_rating', '!=', ContentRating::NSFW->value);
        }
        $this->applyEngagementFilter($query, $filters['engagement'], '(comments_count + shares_count + bookmarks_count + quotes_count)');

        $this->orderCandidates($query, $term, '(comments_count + shares_count + bookmarks_count + quotes_count)');

        return $query->limit($limit)->get()->map(function (Post $post) use ($term) {
            $engagement = (int) $post->comments_count + (int) $post->shares_count
                + (int) $post->bookmarks_count + (int) $post->quotes_count;
            $textScore = (float) ($post->text_score ?? 0);
            $text = trim(strip_tags(html_entity_decode((string) $post->content, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $snippetSource = trim($post->title.' '.$text);

            return $this->result('posts', $post, $post->title ?: Str::limit($text, 72), $text,
                $this->makeSnippet($snippetSource, $term), $post->url, $engagement, $textScore, [
                    'cover' => $post->media->first()?->thumbnail_url ?: $post->media->first()?->source_url,
                    'author' => [
                        'name' => trim($post->user?->name ?? ''),
                        'username' => $post->user?->username,
                        'avatar_url' => $post->user?->avatar_url,
                    ],
                    'content_rating' => $post->content_rating?->value,
                ]);
        });
    }

    private function searchUsers(string $term, Request $request, array $filters, int $limit): SupportCollection
    {
        $viewer = $this->viewer($request);
        $query = User::query()
            ->select(['id', 'first_name', 'last_name', 'username', 'caption', 'bio', 'avatar', 'verified', 'followers_count', 'publications_count', 'created_at'])
            ->active()
            ->author()
            ->whereDoesntHave('privacySettings', fn (Builder $privacy) => $privacy->where('search_privacy', true))
            ->when($viewer, fn (Builder $users) => $users->where('id', '!=', $viewer->id));

        $this->excludeBlockedUsers($query, $viewer);
        $this->applySearchTerm($query, $term, ['first_name', 'last_name', 'username', 'bio'], ['first_name', 'last_name', 'username', 'bio']);
        $this->applyTimeFilter($query, $filters['time']);
        $this->applyEngagementFilter($query, $filters['engagement'], '(followers_count + publications_count)');
        $this->orderCandidates($query, $term, '(followers_count + publications_count)');

        return $query->limit($limit)->get()->map(function (User $user) use ($term) {
            $name = trim($user->name);
            $text = trim((string) $user->bio);
            $engagement = (int) $user->followers_count + (int) $user->publications_count;

            return $this->result('users', $user, $name ?: '@'.$user->username, $text,
                $this->makeSnippet($text ?: $name.' @'.$user->username, $term), '/@'.$user->username, $engagement,
                $this->phpTextScore([$name, $user->username, $text], $term), [
                    'username' => $user->username,
                    'avatar_url' => $user->avatar_url,
                    'verified' => (bool) $user->verified,
                    'followers_count' => (int) $user->followers_count,
                ]);
        });
    }

    private function searchTags(string $term, Request $request, array $filters, int $limit): SupportCollection
    {
        $query = Tag::query()->select('tags.*')->active()->with('aliases');
        $this->applySearchTerm($query, $term, ['name', 'slug'], ['name', 'slug'], 'aliases');
        $this->applyTimeFilter($query, $filters['time']);
        $this->applyEngagementFilter($query, $filters['engagement'], '(posts_count + followers_count)');
        $this->orderCandidates($query, $term, '(posts_count + followers_count)');

        return $query->limit($limit)->get()->map(function (Tag $tag) use ($term) {
            $text = trim((string) $tag->description);
            $aliasNames = $tag->aliases->pluck('name')->implode(' ');

            return $this->result('tags', $tag, $tag->name, $text,
                $this->makeSnippet($text ?: $tag->name.' '.$aliasNames, $term), '/tags/'.$tag->slug,
                (int) $tag->posts_count + (int) $tag->followers_count,
                $this->phpTextScore([$tag->name, $tag->slug, $aliasNames], $term), [
                    'slug' => $tag->slug,
                    'posts_count' => (int) $tag->posts_count,
                    'followers_count' => (int) $tag->followers_count,
                ]);
        });
    }

    private function searchCollections(string $term, Request $request, array $filters, int $limit): SupportCollection
    {
        $viewer = $this->viewer($request);
        $query = Collection::query()
            ->select('collections.*')
            ->visibleTo($viewer)
            ->published()
            ->where('visibility', '!=', CollectionVisibility::PRIVATE->value)
            ->whereHas('owner', fn (Builder $owner) => $owner->where('status', UserStatus::ACTIVE))
            ->with(['owner:id,first_name,last_name,username', 'cover']);

        $this->applySearchTerm($query, $term, ['title', 'description'], ['title', 'description']);
        $this->applyTimeFilter($query, $filters['time']);
        $this->applyEngagementFilter($query, $filters['engagement'], '(posts_count + followers_count)');
        $this->orderCandidates($query, $term, '(posts_count + followers_count)');

        return $query->limit($limit)->get()->map(function (Collection $collection) use ($term) {
            $text = trim((string) $collection->description);
            $cover = $collection->cover;

            return $this->result('collections', $collection, $collection->title, $text,
                $this->makeSnippet($text ?: $collection->title, $term), '/collections/'.$collection->slug,
                (int) $collection->posts_count + (int) $collection->followers_count,
                $this->phpTextScore([$collection->title, $text], $term), [
                    'slug' => $collection->slug,
                    'cover' => $cover?->thumbnail_url ?: $cover?->source_url,
                    'owner' => [
                        'name' => trim($collection->owner?->name ?? ''),
                        'username' => $collection->owner?->username,
                    ],
                    'posts_count' => (int) $collection->posts_count,
                    'followers_count' => (int) $collection->followers_count,
                ]);
        });
    }

    private function applySearchTerm(Builder $query, string $term, array $fullTextColumns, array $likeColumns, ?string $relation = null): void
    {
        if ($term === '') {
            return;
        }

        $pattern = '%'.$term.'%';
        $query->where(function (Builder $matches) use ($pattern, $likeColumns, $relation) {
            foreach ($likeColumns as $column) {
                $matches->orWhereLike($column, $pattern);
            }
            if ($relation) {
                $matches->orWhereHas($relation, function (Builder $related) use ($pattern) {
                    $related->whereLike('name', $pattern)->orWhereLike('slug', $pattern);
                });
            }
        });

        $likeScoreSql = $this->likeScoreExpression($fullTextColumns);
        $likeScoreBindings = $this->likeScoreBindings($fullTextColumns, $term);

        if ($this->hasFullTextIndex($query->getModel()->getTable())) {
            $query->selectRaw(
                '('.$this->fullTextExpression($fullTextColumns).' + '.$likeScoreSql.') AS text_score',
                array_merge([$term], $likeScoreBindings)
            );
        } else {
            $query->selectRaw($likeScoreSql.' AS text_score', $likeScoreBindings);
        }
    }

    private function orderCandidates(Builder $query, string $term, string $engagementExpression): void
    {
        if ($term !== '') {
            $query->orderByDesc('text_score')->orderByRaw($engagementExpression.' DESC');
        } else {
            $query->orderByRaw($engagementExpression.' DESC');
        }

        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    private function hasFullTextIndex(string $table): bool
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return false;
        }

        return in_array($table, ['posts', 'users', 'collections', 'tags', 'tag_aliases'], true);
    }

    private function fullTextExpression(array $columns): string
    {
        return 'COALESCE(MATCH('.implode(', ', $columns).') AGAINST (? IN NATURAL LANGUAGE MODE), 0)';
    }

    private function likeScoreExpression(array $columns): string
    {
        return implode(' + ', array_map(
            fn (string $column) => '(CASE WHEN '.$column.' LIKE ? THEN 5 WHEN '.$column.' LIKE ? THEN 2 ELSE 0 END)',
            $columns
        ));
    }

    private function likeScoreBindings(array $columns, string $term): array
    {
        $bindings = [];
        foreach ($columns as $column) {
            $bindings[] = $term.'%';
            $bindings[] = '%'.$term.'%';
        }

        return $bindings;
    }

    private function applyEngagementFilter(Builder $query, string $engagement, string $expression): void
    {
        if ($engagement !== 'any') {
            $query->whereRaw($expression.' >= ?', [(int) $engagement]);
        }
    }

    private function applyTimeFilter(Builder $query, string $time): void
    {
        $since = match ($time) {
            'day' => now()->subDay(),
            'week' => now()->subWeek(),
            'month' => now()->subMonth(),
            'year' => now()->subYear(),
            default => null,
        };

        if ($since) {
            $query->where('created_at', '>=', $since);
        }
    }

    private function excludeBlockedAuthors(Builder $query, ?User $viewer): void
    {
        if (! $viewer) {
            return;
        }

        $query->whereNotIn('user_id', DB::table(Table::BLOCKS)->select('blocked_id')->where('blocker_id', $viewer->id))
            ->whereNotIn('user_id', DB::table(Table::BLOCKS)->select('blocker_id')->where('blocked_id', $viewer->id));
    }

    private function excludeBlockedUsers(Builder $query, ?User $viewer): void
    {
        if (! $viewer) {
            return;
        }

        $query->whereNotIn('id', DB::table(Table::BLOCKS)->select('blocked_id')->where('blocker_id', $viewer->id))
            ->whereNotIn('id', DB::table(Table::BLOCKS)->select('blocker_id')->where('blocked_id', $viewer->id));
    }

    private function result(string $type, object $entity, string $title, string $summary, string $snippet, string $url, int $engagement, float $textScore, array $extra): array
    {
        $createdAt = $entity->created_at;
        if ($createdAt instanceof \App\Support\DateFormatter) {
            $createdAt = \Illuminate\Support\Carbon::parse($createdAt->getTimestamp());
        }
        $ageDays = $createdAt ? max(0, (now()->timestamp - $createdAt->timestamp) / 86400) : 365;
        $textStrength = $textScore > 0 ? 1 - exp(-$textScore) : 0;
        $engagementStrength = min(log(1 + max(0, $engagement)) / log(501), 1);
        $score = (0.7 * $textStrength) + (0.2 * $engagementStrength) + (0.1 * exp(-$ageDays / 180));

        return [
            'type' => $type,
            'entity' => $entity,
            'id' => $entity->id,
            'title' => $title,
            'summary' => Str::limit($summary, 220),
            'snippet' => $snippet,
            'url' => $url,
            'score' => $score,
            'engagement' => $engagement,
            'created_at' => $createdAt,
            'extra' => $extra,
        ];
    }

    private function makeSnippet(string $text, string $term): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
        if ($text === '' || $term === '') {
            return Str::limit($text, 180);
        }

        $position = mb_stripos($text, $term);
        if ($position === false) {
            return Str::limit($text, 180);
        }

        $start = max(0, $position - 54);
        $snippet = mb_substr($text, $start, 180);

        return ($start > 0 ? '…' : '').$snippet.(mb_strlen($text) > $start + 180 ? '…' : '');
    }

    private function phpTextScore(array $values, string $term): float
    {
        if ($term === '') {
            return 0;
        }

        $score = 0;
        foreach ($values as $value) {
            $value = (string) $value;
            if (mb_strtolower($value) === mb_strtolower($term)) {
                $score = max($score, 8);
            } elseif (mb_stripos($value, $term) === 0) {
                $score = max($score, 5);
            } elseif (mb_stripos($value, $term) !== false) {
                $score = max($score, 2);
            }
        }

        return $score;
    }

    private function viewer(Request $request): ?User
    {
        return $request->user() ?? $request->user('sanctum');
    }
}
