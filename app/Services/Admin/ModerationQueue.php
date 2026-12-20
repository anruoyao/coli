<?php

namespace App\Services\Admin;

use App\Enums\Collection\CollectionStatus;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Post\PostStatus;
use App\Enums\ReportStatus;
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
    public const TYPES = ['report' => 'Report', 'post' => 'Post', 'collection' => 'Collection'];

    public const SEVERITIES = [3 => 'Critical', 2 => 'High', 1 => 'Normal'];

    public const REASONS = [
        'policy' => 'Policy review', 'safety' => 'Safety or harassment', 'privacy' => 'Privacy',
        'spam' => 'Spam or fraud', 'quality' => 'Catalog or content quality', 'other' => 'Other',
    ];

    private const SOURCES = [
        'report' => [Report::class, 'reports', 'created_at'],
        'post' => [Post::class, 'posts', 'moderation_queued_at'],
        'collection' => [Collection::class, 'collections', 'moderation_queued_at'],
    ];

    public function query(array $filters = []): Builder
    {
        $sources = $this->sources($filters);
        $union = null;
        foreach ($sources as $type => [$model, $table, $date]) {
            $morph = (new $model())->getMorphClass();
            $source = $this->pending($type);
            $severity = $type === 'report'
                ? "CASE priority WHEN 'urgent' THEN 3 WHEN 'high' THEN 2 WHEN 'normal' THEN 1 ELSE 1 END"
                : ($type === 'post' ? 'CASE WHEN is_sensitive THEN 2 ELSE 1 END' : '1');
            $queueDate = $type === 'report' ? 'due_at' : $date;
            $source->selectRaw("? AS kind, id, {$queueDate} AS queued_at, {$severity} AS severity", [$type]);
            if ($type === 'report') {
                $source->selectRaw('priority, CASE WHEN due_at < ? THEN 1 ELSE 0 END AS sla_breached', [now()]);
            } else {
                $source->selectRaw('NULL AS priority, 0 AS sla_breached');
            }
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
            ->when($filters['severity'] ?? null, fn ($q, $severity) => $q->where('severity', (int) $severity))
            ->when(($filters['sla'] ?? null) === 'overdue', fn ($q) => $q->where('sla_breached', 1));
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
            };
            $models = $query->get()->keyBy('id');
            foreach ($items as $item) {
                $entry = $models->get($item->id);
                $target = $type === 'report' ? $entry?->reportable : $entry;
                $item->title = $this->title($target);
                $item->slaBreached = (bool) $item->sla_breached;
                $item->text = Str::limit(strip_tags((string) ($target?->content ?: $target?->description ?: $target?->bio)), 2500);
                $item->details = match ($type) {
                    'report' => $entry ? __('admin/moderation.preview.report_details', [
                        'reporter' => $this->handle($entry->reporter?->username), 'reason' => $this->reportReason($entry),
                    ]) : '',
                    'post' => $entry ? __('admin/moderation.preview.post_details', [
                        'author' => $this->handle($entry->user?->username), 'count' => $entry->media_count,
                    ]) : '',
                    'collection' => $entry ? __('admin/moderation.preview.collection_details', [
                        'author' => $this->handle($entry->owner?->username), 'count' => $entry->posts_count,
                    ]) : '',
                };
                $item->reportComment = $type === 'report' ? $entry?->reporter_comment : null;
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
            ?: '#'.$target->id) : __('admin/moderation.preview.unavailable');
    }

    private function handle(?string $username): string
    {
        return $username ? '@'.$username : __('admin/moderation.preview.unavailable_account');
    }

    private function reportReason(Report $report): string
    {
        // Comment and story reports may predate a reason catalog for those types.
        $type = $report->getRawOriginal('type');
        if (! in_array($type, ['post', 'user', 'group'], true)) {
            return __('admin/moderation.preview.reason_number', ['index' => $report->reason_index]);
        }

        return (new ReportService($type))->getReasons()['reasons'][$report->reason_index]['title'] ?? __('admin/moderation.preview.unknown_reason');
    }

    private function detailLink(?object $target): ?string
    {
        return match (true) {
            $target instanceof Post && $target->status === PostStatus::ACTIVE && me()->can('admin.posts.manage') => route('admin.posts.show', $target->id),
            $target instanceof Collection && me()->can('admin.collections.manage') => route('admin.collections.show', $target->id),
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
                409, __('admin/moderation.errors.cannot_queue'));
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
            'post', 'collection' => ['reportable_type' => (new (self::SOURCES[$type][0]))->getMorphClass(), 'reportable_id' => $id],
            default => abort(404),
        };

        return DB::table('reports')->leftJoin('users', 'users.id', '=', 'reports.reporter_id')
            ->where('reports.reportable_type', $target['reportable_type'])->where('reports.reportable_id', $target['reportable_id'])
            ->select('reports.id', 'reports.status', 'reports.type', 'reports.reporter_comment', 'reports.priority', 'reports.due_at', 'reports.created_at', 'users.username')
            ->orderByDesc('reports.id');
    }

    public function decide(array $items, string $decision, int $level, string $category, string $reason): void
    {
        sort($items);
        foreach ($items as $key) {
            [$type, $id] = explode(':', $key, 2);
            abort_unless(isset(self::SOURCES[$type]), 409, __('admin/moderation.errors.unsupported_item'));
            [$model] = self::SOURCES[$type];
            $entry = $model::lockForUpdate()->find($id);
            abort_unless($entry && $this->pending($type)->where('id', $id)->exists(), 409, __('admin/moderation.errors.item_left'));
            $before = $entry->status->value;
            $approved = $decision === 'approve';
            match ($type) {
                'report' => $entry->update(['status' => $approved ? ReportStatus::PROCESSED : ReportStatus::IGNORED]),
                'post' => $this->decidePost($entry, $approved),
                'collection' => $this->decideCollection($entry, $approved, $reason),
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
