<?php

namespace App\Services\Admin;

use App\Enums\Collection\CollectionStatus;
use App\Enums\Cosplay\EntryStatus;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Post\PostStatus;
use App\Enums\ReportStatus;
use App\Models\Character;
use App\Models\Collection;
use App\Models\Post;
use App\Models\User;
use App\Models\Report;
use App\Services\Feedback\ReportService;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModerationQueue
{
    public const TYPES = ['report' => 'Report', 'post' => 'Post', 'collection' => 'Collection', 'character' => 'Character'];

    public const SEVERITIES = [3 => 'Critical', 2 => 'High', 1 => 'Normal'];

    public const REASONS = [
        'policy' => 'Policy review', 'safety' => 'Safety or harassment', 'privacy' => 'Privacy',
        'spam' => 'Spam or fraud', 'quality' => 'Catalog or content quality', 'other' => 'Other',
    ];

    private const SOURCES = [
        'report' => [Report::class, 'reports', 'created_at'],
        'post' => [Post::class, 'posts', 'moderation_queued_at'],
        'collection' => [Collection::class, 'collections', 'moderation_queued_at'],
        'character' => [Character::class, 'characters', 'created_at'],
    ];

    public function query(array $filters = []): Builder
    {
        $sources = $this->sources($filters);
        $union = null;
        foreach ($sources as $type => [$model, $table, $date]) {
            $morph = (new $model())->getMorphClass();
            $source = $this->pending($type);
            $severity = $type === 'report'
                ? "CASE WHEN (type IN ('post', 'group') AND reason_index IN (3, 6, 9)) OR (type = 'user' AND reason_index IN (5, 9)) THEN 3"
                    ." WHEN (type IN ('post', 'group') AND reason_index IN (0, 1, 2, 4)) OR (type = 'user' AND reason_index IN (0, 1, 6, 7, 8)) THEN 2 ELSE 1 END"
                : ($type === 'post' ? 'CASE WHEN is_sensitive THEN 2 ELSE 1 END' : '1');
            $source->selectRaw("? AS kind, id, {$date} AS queued_at, {$severity} AS severity", [$type]);
            $source->when($filters['from'] ?? null, fn ($q, $from) => $q->where($date, '>=', $from));
            $source->when($filters['to'] ?? null, fn ($q, $to) => $q->where($date, '<', Carbon::parse($to)->addDay()->toDateString()));
            if (isset($filters['reporter_id'])) {
                $reporter = $filters['reporter_id'];
                if ($type === 'report') {
                    $source->where('reporter_id', $reporter);
                } else {
                    $source->whereExists(fn ($q) => $q->from('reports')
                        ->where('reportable_type', $morph)->where('reporter_id', $reporter)
                        ->whereColumn('reportable_id', $table.'.id'));
                }
            }
            $union = $union ? $union->unionAll($source) : $source;
        }

        return DB::query()->fromSub($union, 'moderation_queue')
            ->when($filters['severity'] ?? null, fn ($q, $severity) => $q->where('severity', (int) $severity));
    }

    public function export(array $filters): LazyCollection
    {
        $types = array_keys($this->sources($filters));

        return LazyCollection::make(function () use ($types, $filters) {
            foreach ($types as $type) {
                yield from $this->query(['type' => $type] + $filters)->lazyById(500);
            }
        });
    }

    public function counts(): array
    {
        return collect(self::SOURCES)->map(fn ($source, $type) => $this->pending($type)->count())->all();
    }

    private function sources(array $filters): array
    {
        return match ($filters['type'] ?? null) {
            'content' => array_diff_key(self::SOURCES, ['report' => true]),
            null => self::SOURCES,
            default => [$filters['type'] => self::SOURCES[$filters['type']]],
        };
    }

    private function pending(string $type): Builder
    {
        $query = DB::table(self::SOURCES[$type][1]);

        return match ($type) {
            'report' => $query->where('status', ReportStatus::PENDING),
            'post' => $query->whereNotNull('moderation_queued_at')->whereNull('ad_id')
                ->whereIn('status', [PostStatus::ACTIVE, PostStatus::PUBLISHED]),
            'collection' => $query->whereNull('deleted_at')->whereNotNull('moderation_queued_at')
                ->whereIn('status', [CollectionStatus::DRAFT, CollectionStatus::PUBLISHED, CollectionStatus::ARCHIVED]),
            'character' => $query->whereNull('deleted_at')->where('status', EntryStatus::DRAFT),
        };
    }

    public function describe($rows): void
    {
        $types = $rows->groupBy('kind');
        foreach ($types as $type => $items) {
            [$model] = self::SOURCES[$type];
            $query = $model::whereKey($items->pluck('id'));
            $query = match ($type) {
                'report' => $query->with(['reporter:id,username', 'reportable' => fn ($morph) => $morph->morphWith([Post::class => ['media' => $this->previewMedia(...)]])]),
                'post' => $query->with(['user:id,username', 'media' => $this->previewMedia(...)])->withCount('media'),
                'collection' => $query->with('owner:id,username')->withCount('posts'),
                'character' => $query->with('series:id,name'),
            };
            $models = $query->get()->keyBy('id');
            foreach ($items as $item) {
                $entry = $models->get($item->id);
                $target = $type === 'report' ? $entry?->reportable : $entry;
                $item->title = $this->title($target);
                $item->text = Str::limit(strip_tags((string) ($target?->content ?: $target?->description ?: $target?->bio)), 2500);
                $item->details = match ($type) {
                    'report' => $entry ? trim('@'.$entry->reporter?->username.' · '.$this->reportReason($entry).' '.$entry->reporter_comment) : '',
                    'post' => $entry ? '@'.$entry->user?->username.' · '.$entry->media_count.' media' : '',
                    'collection' => $entry ? '@'.$entry->owner?->username.' · '.$entry->posts_count.' posts' : '',
                    'character' => $entry?->series?->name ?? '',
                };
                $item->targetType = $target?->getMorphClass() ?? $entry?->reportable_type;
                $item->targetId = $target?->id ?? $entry?->reportable_id;
                $item->link = $this->detailLink($target);
                $item->canQueueReportedPost = $type === 'report' && $target instanceof Post
                    && $target->status === PostStatus::ACTIVE && ! $target->moderation_queued_at && $target->ad_id === null;
                $item->media = $target instanceof Post ? $target->media->map(fn ($media) => [
                    'type' => $media->type->value, 'url' => $media->source_url,
                ])->filter(fn ($media) => in_array(parse_url($media['url'] ?? '', PHP_URL_SCHEME), ['http', 'https'], true)) : collect();
            }
        }

        $targets = $rows->filter(fn ($item) => $item->targetType && $item->targetId)->groupBy('targetType');
        foreach ($targets as $type => $items) {
            $counts = Report::where('reportable_type', $type)->whereIn('reportable_id', $items->pluck('targetId'))
                ->selectRaw('reportable_id, COUNT(*) AS total')->groupBy('reportable_id')->pluck('total', 'reportable_id');
            foreach ($items as $item) {
                $item->relatedCount = $counts[$item->targetId] ?? 0;
            }
        }
    }

    private function previewMedia($query): void
    {
        $query->where('status', MediaStatus::PROCESSED)
            ->whereIn('type', [MediaType::IMAGE, MediaType::GIF, MediaType::VIDEO, MediaType::AUDIO])
            ->orderBy('id')->limit(4);
    }

    private function title(?object $target): string
    {
        return $target ? (Str::limit(strip_tags((string) ($target->title ?: $target->name ?: $target->content)), 95)
            ?: '#'.$target->id) : 'Unavailable content';
    }

    private function reportReason(Report $report): string
    {
        // Comment and story reports may predate a reason catalog for those types.
        $type = $report->getRawOriginal('type');
        if (! in_array($type, ['post', 'user', 'group'], true)) {
            return 'Reason #'.$report->reason_index;
        }

        return (new ReportService($type))->getReasons()['reasons'][$report->reason_index]['title'] ?? 'Unknown reason';
    }

    private function detailLink(?object $target): ?string
    {
        return match (true) {
            $target instanceof Post && $target->status === PostStatus::ACTIVE && me()->can('admin.posts.manage') => route('admin.posts.show', $target->id),
            $target instanceof Collection && me()->can('admin.collections.manage') => route('admin.collections.show', $target->id),
            $target instanceof Character && me()->can('admin.cosplay.manage') => route('admin.cosplay.characters.edit', $target->id),
            $target instanceof User && me()->can('admin.users.view') => route('admin.users.overview', $target->id),
            default => null,
        };
    }

    public function reportTargetsPost(int $id): bool
    {
        return Report::where('reportable_type', (new Post())->getMorphClass())->where('reportable_id', $id)
            ->where('status', ReportStatus::PENDING)->exists();
    }

    public function enqueue(string $type, int $id): void
    {
        abort_unless(in_array($type, ['post', 'collection'], true), 404);
        [$model] = self::SOURCES[$type];
        DB::transaction(function () use ($type, $id, $model) {
            $entry = $model::lockForUpdate()->findOrFail($id);
            abort_if($type === 'post' && ($entry->status !== PostStatus::ACTIVE || $entry->ad_id !== null),
                409, 'This item cannot enter review.');
            if (! $entry->moderation_queued_at) {
                $entry->forceFill(['moderation_queued_at' => now()])->save();
                AdminAudit::record('moderation', 'queued', $type, $id);
            }
        }, 3);
    }

    public function related(string $type, int $id): Builder
    {
        $target = match ($type) {
            'report' => Report::findOrFail($id)->only(['reportable_type', 'reportable_id']),
            'post', 'collection', 'character' => ['reportable_type' => (new (self::SOURCES[$type][0]))->getMorphClass(), 'reportable_id' => $id],
            default => abort(404),
        };

        return DB::table('reports')->leftJoin('users', 'users.id', '=', 'reports.reporter_id')
            ->where('reports.reportable_type', $target['reportable_type'])->where('reports.reportable_id', $target['reportable_id'])
            ->select('reports.id', 'reports.status', 'reports.type', 'reports.reporter_comment', 'reports.created_at', 'users.username')
            ->orderByDesc('reports.id');
    }

    public function decide(array $items, string $decision, int $level, string $category, string $reason): void
    {
        sort($items);
        foreach ($items as $key) {
            [$type, $id] = explode(':', $key, 2);
            [$model] = self::SOURCES[$type];
            $entry = $model::lockForUpdate()->find($id);
            abort_unless($entry && $this->pending($type)->where('id', $id)->exists(), 409, 'An item has already left the queue. Reload and try again.');
            $before = $entry->status->value;
            $approved = $decision === 'approve';
            match ($type) {
                'report' => $entry->update(['status' => $approved ? ReportStatus::PROCESSED : ReportStatus::IGNORED]),
                'post' => $this->decidePost($entry, $approved),
                'collection' => $this->decideCollection($entry, $approved, $reason),
                'character' => $entry->update(['status' => $approved ? EntryStatus::ACTIVE : EntryStatus::INACTIVE]),
            };
            AdminAudit::record('moderation', $decision, $type, (int) $id, [
                'before' => $before, 'after' => $entry->status->value,
                'level' => $level, 'category' => $category, 'reason' => $reason,
                'user_id' => $entry->user_id,
            ]);
        }
    }

    private function decidePost(Post $post, bool $approved): void
    {
        $previous = $post->status;
        $post->status = $approved ? PostStatus::ACTIVE : PostStatus::DELETED;
        $post->moderation_queued_at = null;
        $post->save();
        if (! $approved && $previous === PostStatus::ACTIVE) {
            DB::table('users')->where('id', $post->user_id)->where('publications_count', '>', 0)->decrement('publications_count');
            $post->pins()->delete();
            if ($post->quote_post_id) {
                Post::whereKey($post->quote_post_id)->where('quotes_count', '>', 0)->decrement('quotes_count');
            }
        }
    }

    private function decideCollection(Collection $entry, bool $approved, string $reason): void
    {
        $entry->status = $approved ? CollectionStatus::PUBLISHED : CollectionStatus::ARCHIVED;
        $entry->moderation_queued_at = null;
        $entry->moderation_rejected_at = $approved ? null : now();
        $entry->settings = array_merge($entry->settings ?? [], [
            'moderation_reason' => $reason,
            'moderation_action' => $approved ? 'approved' : 'rejected',
            'moderated_at' => now()->toIso8601String(),
        ]);
        $entry->save();
    }
}
