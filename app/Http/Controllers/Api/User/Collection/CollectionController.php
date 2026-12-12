<?php

namespace App\Http\Controllers\Api\User\Collection;

use App\Actions\Collection\AddPostToCollection;
use App\Actions\Collection\CreateCollection;
use App\Actions\Collection\FollowCollection;
use App\Actions\Collection\ReorderCollectionPosts;
use App\Actions\Collection\UpdateCollection;
use App\Enums\Collection\CollectionVisibility;
use App\Enums\Media\MediaVisibility;
use App\Enums\Post\ContentRating;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\Collection\AddCollectionPostRequest;
use App\Http\Requests\User\Collection\ListCollectionsRequest;
use App\Http\Requests\User\Collection\ReorderCollectionPostsRequest;
use App\Http\Requests\User\Collection\StoreCollectionRequest;
use App\Http\Requests\User\Collection\UpdateCollectionRequest;
use App\Http\Resources\Guest\GuestPostResource;
use App\Http\Resources\User\Collection\CollectionResource;
use App\Http\Resources\User\Timeline\TimelineResource;
use App\Models\Collection;
use App\Models\Post;
use App\Models\User;
use App\Services\Collection\CollectionPosts;
use App\Support\Guest\GuestContentScope;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CollectionController extends Controller
{
    use SupportsApiResponses;

    public function index(ListCollectionsRequest $request): JsonResponse
    {
        return $this->listCollections($request, Collection::where('user_id', $request->user()->id));
    }

    public function forUser(ListCollectionsRequest $request, string $username): JsonResponse
    {
        $owner = User::activeByUsername($username)->first();
        if (! $owner) {
            return $this->responseResourceNotFoundError('User', $username);
        }

        return $this->listCollections($request, Collection::where('user_id', $owner->id));
    }

    public function feed(ListCollectionsRequest $request): JsonResponse
    {
        $query = $request->user()
            ? Collection::published()->followedBy($request->user())
            : Collection::published()->where('visibility', CollectionVisibility::PUBLIC);

        return $this->listCollections($request, $query);
    }

    public function store(StoreCollectionRequest $request, CreateCollection $action): JsonResponse
    {
        $collection = $action->execute($request->user(), $request->validated());

        return $this->summary($request, $collection, 201);
    }

    public function show(ListCollectionsRequest $request, Collection $slug, CollectionPosts $posts): JsonResponse
    {
        $viewer = $request->user() ?? $request->user('sanctum');
        $this->authorizeView($viewer, $slug);

        $collection = Collection::withSummary($viewer)->findOrFail($slug->id);
        $page = $this->readablePosts($request, $viewer, $collection, $posts)
            ->with(['user', 'media' => fn ($media) => $media->where('visibility', MediaVisibility::VISIBLE)])
            ->simplePaginate($request->integer('per_page', 20));
        $collection->setRelation('posts', $page->getCollection());

        return $this->responseSuccess([
            'data' => CollectionResource::make($collection),
            'meta' => $this->pagination($page),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, Collection $slug, string $hashId, CollectionPosts $posts): JsonResponse
    {
        $viewer = $request->user() ?? $request->user('sanctum');
        $this->authorizeView($viewer, $slug);

        $sequence = $this->readablePosts($request, $viewer, $slug, $posts);
        $current = (clone $sequence)->where('posts.id', decode_id($hashId))->firstOrFail(['posts.id']);
        $position = $current->pivot->position;
        $pivotId = $current->pivot->id;
        $before = (clone $sequence)->whereRaw('(collection_post.position, collection_post.id) < (?, ?)', [$position, $pivotId]);
        $after = (clone $sequence)->whereRaw('(collection_post.position, collection_post.id) > (?, ?)', [$position, $pivotId]);
        $previous = (clone $before)->reorder('collection_post.position', 'desc')
            ->orderByDesc('collection_post.id')->first(['posts.id']);
        $next = $after->first(['posts.id']);
        $post = ($viewer ? Post::timelineFormatPosts() : GuestContentScope::posts())
            ->with(['media' => fn ($media) => $media->where('visibility', MediaVisibility::VISIBLE)])
            ->findOrFail($current->id);

        return $this->responseSuccess(['data' => [
            'post' => $viewer ? TimelineResource::make($post) : GuestPostResource::make($post),
            'position' => $position,
            'number' => $before->count() + 1,
            'total' => $sequence->count(),
            'previous' => $previous?->hash_id,
            'next' => $next?->hash_id,
        ]])->header('Cache-Control', 'private, no-store');
    }

    private function authorizeView(?User $viewer, Collection $collection): void
    {
        if ($viewer) {
            Gate::forUser($viewer)->authorize('view', $collection);
        } else {
            Collection::visibleTo(null, true)->whereKey($collection->id)->firstOrFail();
        }
    }

    private function readablePosts(Request $request, ?User $viewer, Collection $collection, CollectionPosts $posts): BelongsToMany
    {
        $relation = $collection->posts();
        $posts->visibleTo($relation->getQuery(), $viewer)->visibleContent($request)
            ->when(! $viewer, fn ($query) => $query->where('content_rating', '!=', ContentRating::SENSITIVE));

        return $relation;
    }

    public function update(UpdateCollectionRequest $request, Collection $slug, UpdateCollection $action): JsonResponse
    {
        $collection = $action->execute($request->user(), $slug, $request->validated());

        return $this->summary($request, $collection);
    }

    public function destroy(Collection $slug): JsonResponse
    {
        Gate::authorize('delete', $slug);
        $slug->delete();

        return $this->responseSuccess(['data' => null]);
    }

    public function addPost(AddCollectionPostRequest $request, Collection $slug, Post $post, AddPostToCollection $action): JsonResponse
    {
        return $this->summary($request, $action->execute($request->user(), $slug, $post, $request->validated()));
    }

    public function removePost(Request $request, Collection $slug, Post $post, AddPostToCollection $action): JsonResponse
    {
        return $this->summary($request, $action->remove($request->user(), $slug, $post));
    }

    public function reorderPosts(ReorderCollectionPostsRequest $request, Collection $slug, ReorderCollectionPosts $action): JsonResponse
    {
        try {
            $collection = $action->execute($request->user(), $slug, array_map('intval', $request->validated('post_ids')));
        } catch (ValidationException $exception) {
            return $this->responseValidationError(['message' => $exception->getMessage(), 'errors' => $exception->errors()]);
        }

        return $this->summary($request, $collection);
    }

    public function follow(Request $request, Collection $slug, FollowCollection $action): JsonResponse
    {
        return $this->summary($request, $action->execute($request->user(), $slug));
    }

    public function unfollow(Request $request, Collection $slug, FollowCollection $action): JsonResponse
    {
        $action->unfollow($request->user(), $slug);

        return $this->responseSuccess(['data' => [
            'followers_count' => $slug->refresh()->followers_count,
            'is_following' => false,
        ]]);
    }

    private function listCollections(ListCollectionsRequest $request, Builder $query): JsonResponse
    {
        $viewer = $request->user();
        $page = $query->visibleTo($viewer)->withSummary($viewer)->latest('published_at')->latest('id')
            ->simplePaginate($request->integer('per_page', 20));

        return $this->responseSuccess([
            'data' => CollectionResource::collection($page->getCollection()),
            'meta' => $this->pagination($page),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function summary(Request $request, Collection $collection, int $status = 200): JsonResponse
    {
        $collection = Collection::withSummary($request->user())->findOrFail($collection->id);

        return $this->responseSuccess(['data' => CollectionResource::make($collection)], $status);
    }

    private function pagination(Paginator $page): array
    {
        return [
            'current_page' => $page->currentPage(),
            'per_page' => $page->perPage(),
            'has_more' => $page->hasMorePages(),
        ];
    }
}
