<?php

namespace App\Http\Controllers\Admin\Collection;

use App\Actions\Media\DeleteMediaAction;
use App\Constants\Filesystem;
use App\Enums\Collection\CollectionStatus;
use App\Enums\Collection\CollectionVisibility;
use App\Enums\Media\MediaStatus;
use App\Enums\Media\MediaType;
use App\Enums\Media\MediaVisibility;
use App\Http\Controllers\Controller;
use App\Models\AdminConfigChangeLog;
use App\Models\Collection;
use App\Models\CollectionFollower;
use App\Models\CollectionPost;
use App\Models\Media;
use App\Models\User;
use App\Services\Collection\CollectionPosts;
use App\Support\Views\Flash;
use App\Services\Filesystem\RoundRobin\RoundRobinService;
use App\Services\Filesystem\Upload\ImageUploadService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Throwable;

class CollectionController extends Controller
{
    public function __construct(
        private CollectionPosts $collectionPosts,
        private RoundRobinService $roundRobinService,
    ) {}

    public function index(Request $request)
    {
        $this->authorizeAdminCollections();

        $filters = $this->filters($request);
        $collections = $this->applySorting(
            $this->collectionQuery($filters)
                ->with(['owner', 'cover'])
                ->withCount([
                    'posts as actual_posts_count',
                    'followers as actual_followers_count',
                ]),
            $filters['sort'],
        )->paginate(15)->withQueryString();

        return view('admin::collections.index.index', [
            'collections' => $collections,
            'filters' => $filters,
            'authors' => $this->authors(),
            'stats' => $this->statistics(),
            'statuses' => ['draft', 'published', 'rejected', 'archived'],
            'visibilities' => CollectionVisibility::cases(),
        ]);
    }

    public function export(Request $request)
    {
        $this->authorizeAdminCollections();

        $filters = $this->filters($request);
        $query = $this->applySorting(
            $this->collectionQuery($filters)
                ->with(['owner', 'cover'])
                ->withCount([
                    'posts as actual_posts_count',
                    'followers as actual_followers_count',
                ]),
            $filters['sort'],
        );
        $filename = 'collections-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                __('admin/collections.export.id'),
                __('admin/collections.export.title'),
                __('admin/collections.export.author'),
                __('admin/collections.export.status'),
                __('admin/collections.export.visibility'),
                __('admin/collections.export.posts'),
                __('admin/collections.export.followers'),
                __('admin/collections.export.featured'),
                __('admin/collections.export.created_at'),
            ]);

            foreach ($query->cursor() as $collection) {
                $collection->loadMissing(['owner', 'cover']);
                fputcsv($output, [
                    $collection->id,
                    $collection->title,
                    $collection->owner?->username ?: $collection->user_id,
                    $collection->status->value,
                    $collection->visibility->value,
                    $collection->actual_posts_count ?? $collection->posts_count,
                    $collection->actual_followers_count ?? $collection->followers_count,
                    $this->isFeatured($collection) ? '1' : '0',
                    $collection->created_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function show(int $collectionId)
    {
        $this->authorizeAdminCollections();

        $collection = Collection::with(['owner', 'cover'])->findOrFail($collectionId);
        $posts = $collection->posts()->with('user')->get();
        $otherCollections = Collection::query()
            ->where('id', '!=', $collection->id)
            ->orderBy('title')
            ->get(['id', 'title']);

        return view('admin::collections.show.index', [
            'collection' => $collection,
            'posts' => $posts,
            'otherCollections' => $otherCollections,
            'visibilities' => CollectionVisibility::cases(),
        ]);
    }

    public function update(Request $request, int $collectionId)
    {
        $this->authorizeAdminCollections();

        $collection = Collection::findOrFail($collectionId);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'visibility' => ['required', Rule::enum(CollectionVisibility::class)],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:255'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            'cover' => [
                'nullable',
                'image',
                config('user.validation.cover.mimes'),
                config('user.validation.cover.max'),
            ],
        ]);

        $before = $collection->only(['title', 'description', 'visibility', 'seo_title', 'seo_description', 'seo_keywords', 'cover_media_id']);
        $oldCover = $collection->cover()->first();
        $newCover = null;

        try {
            if ($request->hasFile('cover')) {
                $newCover = $this->uploadCover($collection, $request);
                $data['cover_media_id'] = $newCover->id;
            }

            $collection->fill(collect($data)->except('cover')->all());
            $collection->save();

            if ($newCover && $oldCover && $oldCover->mediaable_type === $collection->getMorphClass()) {
                (new DeleteMediaAction($oldCover))->execute();
            }
        } catch (Throwable $exception) {
            if ($newCover) {
                (new DeleteMediaAction($newCover))->execute();
            }

            throw $exception;
        }

        $this->recordAudit('updated', $collection, [
            'before' => $before,
            'after' => $collection->only(['title', 'description', 'visibility', 'seo_title', 'seo_description', 'seo_keywords', 'cover_media_id']),
        ]);

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.updated')))->get());
    }

    public function approve(Request $request, int $collectionId)
    {
        return $this->moderate($request, $collectionId, CollectionStatus::PUBLISHED, 'approved');
    }

    public function reject(Request $request, int $collectionId)
    {
        return $this->moderate($request, $collectionId, CollectionStatus::ARCHIVED, 'rejected');
    }

    public function publish(Request $request, int $collectionId)
    {
        $this->authorizeAdminCollections();

        $collection = Collection::findOrFail($collectionId);
        $collection->update(['status' => CollectionStatus::PUBLISHED]);
        $this->recordAudit('published', $collection);

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.published')))->get());
    }

    public function unpublish(Request $request, int $collectionId)
    {
        $this->authorizeAdminCollections();

        $collection = Collection::findOrFail($collectionId);
        $collection->update(['status' => CollectionStatus::DRAFT]);
        $this->recordAudit('unpublished', $collection);

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.unpublished')))->get());
    }

    public function featured(Request $request, int $collectionId)
    {
        $this->authorizeAdminCollections();

        $data = $request->validate([
            'featured' => ['required', 'boolean'],
            'featured_order' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ]);
        $collection = Collection::findOrFail($collectionId);
        $settings = $collection->settings ?: [];
        $settings['featured'] = (bool) $data['featured'];
        $settings['featured_order'] = (int) ($data['featured_order'] ?? 0);
        $collection->update(['settings' => $settings]);

        $this->recordAudit('featured_updated', $collection, [
            'featured' => $settings['featured'],
            'featured_order' => $settings['featured_order'],
        ]);

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.featured_updated')))->get());
    }

    public function merge(Request $request, int $collectionId)
    {
        $this->authorizeAdminCollections();

        $data = $request->validate([
            'target_collection_id' => ['required', 'integer', 'exists:collections,id', Rule::notIn([$collectionId])],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);
        $sourceId = $collectionId;
        $targetId = (int) $data['target_collection_id'];

        abort_if($sourceId === $targetId, 422, __('admin/collections.validation.merge_self'));

        [$source, $target, $movedPosts, $movedFollowers] = DB::transaction(function () use ($sourceId, $targetId) {
            $source = Collection::query()->lockForUpdate()->findOrFail($sourceId);
            $target = Collection::query()->lockForUpdate()->findOrFail($targetId);
            $targetItems = $this->collectionPosts->ordered($target);
            $sourceItems = $this->collectionPosts->ordered($source);
            $seenPostIds = $targetItems->pluck('post_id')->all();
            $position = $targetItems->count();
            $movedPosts = 0;
            $movedFollowers = 0;

            foreach ($sourceItems as $item) {
                if (in_array($item->post_id, $seenPostIds, true)) {
                    $item->delete();
                    continue;
                }

                $item->update([
                    'collection_id' => $target->id,
                    'position' => $position++,
                ]);
                $seenPostIds[] = $item->post_id;
                $movedPosts++;
            }

            $sourceFollowers = CollectionFollower::query()
                ->where('collection_id', $source->id)
                ->lockForUpdate()
                ->get();
            foreach ($sourceFollowers as $follower) {
                $alreadyFollowing = CollectionFollower::query()
                    ->where('collection_id', $target->id)
                    ->where('user_id', $follower->user_id)
                    ->exists();
                if ($alreadyFollowing) {
                    $follower->delete();
                    continue;
                }

                $follower->update(['collection_id' => $target->id]);
                $movedFollowers++;
            }

            $this->collectionPosts->savePositions($this->collectionPosts->ordered($target));
            $source->syncPostsCount();
            $target->syncPostsCount();
            $source->syncFollowersCount();
            $target->syncFollowersCount();
            $source->delete();

            return [$source, $target, $movedPosts, $movedFollowers];
        });

        $this->recordAudit('merged', $target, [
            'source_collection_id' => $source->id,
            'target_collection_id' => $target->id,
            'moved_posts' => $movedPosts,
            'moved_followers' => $movedFollowers,
            'reason' => $data['reason'] ?? null,
        ]);

        return redirect()->route('admin.collections.show', $target->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.merged')))->get());
    }

    public function removePost(int $collectionId, int $postId)
    {
        $this->authorizeAdminCollections();

        $collection = Collection::findOrFail($collectionId);
        $removed = DB::transaction(function () use ($collection, $postId) {
            $collection = Collection::query()->lockForUpdate()->findOrFail($collection->id);
            $removed = CollectionPost::query()
                ->where('collection_id', $collection->id)
                ->where('post_id', $postId)
                ->delete();
            $this->collectionPosts->savePositions($this->collectionPosts->ordered($collection));
            $collection->syncPostsCount();

            return $removed;
        });

        if ($removed) {
            $this->recordAudit('post_removed', $collection, ['post_id' => $postId]);
        }

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.post_removed')))->get());
    }

    public function reorderPosts(Request $request, int $collectionId)
    {
        $this->authorizeAdminCollections();

        $data = $request->validate([
            'positions' => ['required', 'array', 'max:1000'],
            'positions.*' => ['required', 'integer', 'min:0', 'max:1000000'],
        ]);
        $collection = Collection::findOrFail($collectionId);
        $requested = collect($data['positions'])
            ->sortBy(fn ($position) => (int) $position)
            ->keys()
            ->map(fn ($id) => (int) $id)
            ->values();

        DB::transaction(function () use ($collection, $requested) {
            $collection = Collection::query()->lockForUpdate()->findOrFail($collection->id);
            $items = $this->collectionPosts->ordered($collection);
            $currentIds = $items->pluck('post_id')->map(fn ($id) => (int) $id)->values();

            if ($currentIds->diff($requested)->isNotEmpty() || $requested->diff($currentIds)->isNotEmpty()) {
                abort(422, __('admin/collections.validation.invalid_post_order'));
            }

            $this->collectionPosts->savePositions($requested->map(fn (int $postId) => $items->firstWhere('post_id', $postId)));
        });

        $this->recordAudit('posts_reordered', $collection, ['post_ids' => $requested->all()]);

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.posts_reordered')))->get());
    }

    public function destroy(int $collectionId)
    {
        $this->authorizeAdminCollections();

        $collection = Collection::findOrFail($collectionId);
        $collection->delete();
        $this->recordAudit('deleted', $collection, ['deleted_at' => now()->toIso8601String()]);

        return redirect()->route('admin.collections.index')
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.deleted')))->get());
    }

    private function moderate(Request $request, int $collectionId, CollectionStatus $status, string $action)
    {
        $this->authorizeAdminCollections();

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $collection = Collection::findOrFail($collectionId);
        $settings = $collection->settings ?: [];
        $settings['moderation_reason'] = $data['reason'];
        $settings['moderation_action'] = $action;
        $settings['moderated_at'] = now()->toIso8601String();
        $collection->update([
            'status' => $status,
            'settings' => $settings,
        ]);
        $this->recordAudit($action, $collection, ['reason' => $data['reason']]);

        return redirect()->route('admin.collections.show', $collection->id)
            ->with('flashMessage', (new Flash(content: __('admin/flash.collection.' . $action)))->get());
    }

    private function uploadCover(Collection $collection, Request $request): Media
    {
        $file = $request->file('cover');
        $roundRobinDisks = $this->roundRobinService->getRoundRobinDisks();
        $disk = empty($roundRobinDisks) ? static_storage_disk() : $this->roundRobinService->getNextDisk();
        $imageData = app(ImageUploadService::class)
            ->load($file->getRealPath())
            ->setNamespace(Filesystem::mediaNamespace('collections/covers'))
            ->setStorageDisk($disk)
            ->crop(1200, 630)
            ->compress(config('user.cover_config.compress_rate'))
            ->upload();

        return $collection->media()->create([
            'source_path' => $imageData['image_path'],
            'disk' => $imageData['disk'],
            'type' => MediaType::IMAGE,
            'status' => MediaStatus::PROCESSED,
            'visibility' => MediaVisibility::VISIBLE,
            'extension' => $file->getClientOriginalExtension(),
            'mime' => $file->getClientMimeType(),
            'size' => $imageData['image_size'],
            'metadata' => [],
        ]);
    }

    private function collectionQuery(array $filters): Builder
    {
        return Collection::query()
            ->when($filters['status'] !== 'all', function (Builder $query) use ($filters) {
                if ($filters['status'] === 'rejected') {
                    return $query->where('status', CollectionStatus::ARCHIVED)
                        ->where('settings->moderation_action', 'rejected');
                }

                if ($filters['status'] === 'archived') {
                    return $query->where('status', CollectionStatus::ARCHIVED)
                        ->where(function (Builder $query) {
                            $query->whereNull('settings->moderation_action')
                                ->orWhere('settings->moderation_action', '!=', 'rejected');
                        });
                }

                return $query->where('status', $filters['status']);
            })
            ->when($filters['visibility'] !== 'all', fn (Builder $query) => $query->where('visibility', $filters['visibility']))
            ->when($filters['author'], fn (Builder $query) => $query->where('user_id', $filters['author']))
            ->when($filters['keyword'] !== '', function (Builder $query) use ($filters) {
                $keyword = '%' . $filters['keyword'] . '%';
                $query->where(function (Builder $query) use ($keyword) {
                    $query->where('title', 'like', $keyword)
                        ->orWhere('description', 'like', $keyword)
                        ->orWhere('slug', 'like', $keyword)
                        ->orWhereHas('owner', fn (Builder $owner) => $owner
                            ->where('username', 'like', $keyword)
                            ->orWhere('first_name', 'like', $keyword)
                            ->orWhere('last_name', 'like', $keyword));
                });
            })
            ->when($filters['from'], fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when($filters['to'], fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['to']));
    }

    private function applySorting(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'posts' => $query->orderByDesc('actual_posts_count')->orderByDesc('id'),
            'followers' => $query->orderByDesc('actual_followers_count')->orderByDesc('id'),
            'featured' => $query
                ->orderByRaw("CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(settings, '$.featured')), '0') AS UNSIGNED) DESC")
                ->orderByRaw("CAST(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(settings, '$.featured_order')), '0') AS UNSIGNED) ASC")
                ->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    private function filters(Request $request): array
    {
        $status = $request->string('status')->value;
        $visibility = $request->string('visibility')->value;
        $sort = $request->string('sort')->value;

        return [
            'status' => in_array($status, ['draft', 'published', 'rejected', 'archived'], true) ? $status : 'all',
            'visibility' => in_array($visibility, array_column(CollectionVisibility::cases(), 'value'), true) ? $visibility : 'all',
            'author' => $request->integer('author') > 0 ? $request->integer('author') : null,
            'keyword' => trim($request->string('keyword')->value),
            'from' => $this->dateFilter($request->string('from')->value),
            'to' => $this->dateFilter($request->string('to')->value),
            'sort' => in_array($sort, ['posts', 'followers', 'latest'], true) ? $sort : 'latest',
        ];
    }

    private function dateFilter(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function authors(): SupportCollection
    {
        return User::query()
            ->whereIn('id', Collection::query()->select('user_id')->distinct())
            ->orderBy('username')
            ->get(['id', 'first_name', 'last_name', 'username']);
    }

    private function statistics(): array
    {
        $collections = Collection::query();

        return [
            'total' => (clone $collections)->count(),
            'public' => (clone $collections)->where('visibility', CollectionVisibility::PUBLIC)->count(),
            'private' => (clone $collections)->where('visibility', CollectionVisibility::PRIVATE)->count(),
            'average_posts' => round((float) ((clone $collections)->avg('posts_count') ?: 0), 1),
            'top' => Collection::query()
                ->with('owner')
                ->withCount('posts as actual_posts_count')
                ->orderByDesc('actual_posts_count')
                ->orderByDesc('followers_count')
                ->orderByDesc('id')
                ->limit(10)
                ->get(),
        ];
    }

    private function isFeatured(Collection $collection): bool
    {
        return (bool) data_get($collection->settings, 'featured', false);
    }

    private function authorizeAdminCollections(): void
    {
        Gate::authorize('admin.collections.manage');
    }

    private function recordAudit(string $action, Collection $collection, array $changes = []): void
    {
        AdminConfigChangeLog::record('collections', $action, array_merge([
            'collection_id' => $collection->id,
        ], $changes));
    }
}
