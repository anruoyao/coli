<?php

namespace App\Http\Controllers\Api\Cosplay;

use App\Enums\Media\MediaVisibility;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cosplay\ListEntriesRequest;
use App\Http\Resources\Cosplay\CharacterResource;
use App\Http\Resources\Cosplay\CosplayWorkResource;
use App\Http\Resources\Cosplay\SeriesResource;
use App\Models\Character;
use App\Models\CharacterFollower;
use App\Models\CreditRole;
use App\Models\Series;
use App\Services\Collection\CollectionPosts;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CatalogController extends Controller
{
    use SupportsApiResponses;

    public function series(ListEntriesRequest $request): JsonResponse
    {
        $page = Series::active()->search($request->validated('q'))->with('cover')
            ->featuredFirst()->orderBy('name')->orderBy('id')->simplePaginate($request->integer('per_page', 20));

        return $this->pageResponse($page, SeriesResource::class);
    }

    public function characters(ListEntriesRequest $request): JsonResponse
    {
        $viewer = $request->user() ?? $request->user('sanctum');
        $seriesId = $request->validated('series_id');
        $page = Character::active()->search($request->validated('q'))
            ->when($seriesId, fn (Builder $query) => $query->where('series_id', $seriesId)
                ->whereHas('series', fn (Builder $series) => $series->active()))
            ->with(['avatar', 'series' => fn ($series) => $series->active()])->withCount('followers')
            ->when($viewer, fn (Builder $query) => $query->withExists([
                'followers as is_following' => fn (Builder $followers) => $followers->whereKey($viewer->id),
            ]))
            ->featuredFirst()->orderBy('name')->orderBy('id')->simplePaginate($request->integer('per_page', 20));

        return $this->pageResponse($page, CharacterResource::class);
    }

    public function showSeries(string $slug): JsonResponse
    {
        $series = $this->entry(Series::class, $slug)->load('cover');

        return $this->responseSuccess(['data' => SeriesResource::make($series)]);
    }

    public function showCharacter(Request $request, string $slug): JsonResponse
    {
        $viewer = $request->user() ?? $request->user('sanctum');
        $character = $this->entry(Character::class, $slug)
            ->load(['avatar', 'series' => fn ($series) => $series->active()])->loadCount('followers');

        if ($viewer) {
            $character->is_following = $character->followers()->whereKey($viewer->id)->exists();
        }

        return $this->responseSuccess(['data' => CharacterResource::make($character)]);
    }

    public function seriesWorks(ListEntriesRequest $request, string $slug): JsonResponse
    {
        return $this->works($request, Series::active()->where('slug', $slug)->firstOrFail()->works());
    }

    public function characterWorks(ListEntriesRequest $request, string $slug): JsonResponse
    {
        return $this->works($request, Character::active()->where('slug', $slug)->firstOrFail()->works());
    }

    public function relatedCharacters(ListEntriesRequest $request, string $slug): JsonResponse
    {
        $character = Character::active()->where('slug', $slug)->firstOrFail();
        $page = Character::active()->whereKeyNot($character->id)
            ->when($character->series_id, fn (Builder $query) => $query->where('series_id', $character->series_id))
            ->with(['avatar', 'series' => fn ($series) => $series->active()])->withCount('followers')
            ->featuredFirst()->orderBy('name')->orderBy('id')->simplePaginate($request->integer('per_page', 8));

        return $this->pageResponse($page, CharacterResource::class);
    }

    public function creditRoles(): JsonResponse
    {
        return $this->responseSuccess(['data' => CreditRole::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function follow(Request $request, string $slug): JsonResponse
    {
        return $this->setFollowing($request, $slug, true);
    }

    public function unfollow(Request $request, string $slug): JsonResponse
    {
        return $this->setFollowing($request, $slug, false);
    }

    private function entry(string $model, string $slug): Series|Character
    {
        $slug = strtolower($slug);
        $attributes = Cache::remember($model::detailCacheKey($slug), 600, function () use ($model, $slug) {
            $entry = $model::active()->where('slug', $slug)->firstOrFail();
            abort_unless($entry->slug === $slug, 404);

            return $entry->getAttributes();
        });

        return (new $model())->newFromBuilder($attributes);
    }

    private function works(ListEntriesRequest $request, HasMany $works): JsonResponse
    {
        $viewer = $request->user() ?? $request->user('sanctum');
        $visiblePost = function (Builder $post) use ($request, $viewer) {
            app(CollectionPosts::class)->visibleTo($post, $viewer)->visibleContent($request);
            if (! $viewer) {
                $post->where('is_sensitive', false);
            }
        };

        $page = $works->whereHas('post', $visiblePost)
            ->with([
                'post' => fn ($post) => $visiblePost($post->getQuery()),
                'post.user',
                'post.media' => fn ($media) => $media->where('visibility', MediaVisibility::VISIBLE),
            ])
            ->latest('id')->simplePaginate($request->integer('per_page', 20));

        $page->setCollection($page->getCollection()->filter(fn ($work) => $work->post !== null)->values());

        return $this->pageResponse($page, CosplayWorkResource::class);
    }

    private function setFollowing(Request $request, string $slug, bool $following): JsonResponse
    {
        $data = DB::transaction(function () use ($request, $slug, $following) {
            $character = Character::active()->where('slug', $slug)->lockForUpdate()->firstOrFail();
            $membership = [
                'character_id' => $character->id,
                'user_id' => $request->user()->id,
            ];

            if ($following) {
                CharacterFollower::firstOrCreate($membership);
            } else {
                CharacterFollower::where($membership)->delete();
            }

            return ['is_following' => $following, 'followers_count' => $character->followers()->count()];
        }, 3);

        return $this->responseSuccess(['data' => $data]);
    }

    private function pageResponse(Paginator $page, string $resource): JsonResponse
    {
        return $this->responseSuccess([
            'data' => $resource::collection($page->getCollection()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'has_more' => $page->hasMorePages(),
            ],
        ]);
    }
}
