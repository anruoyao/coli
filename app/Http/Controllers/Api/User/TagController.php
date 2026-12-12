<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\TagResource;
use App\Http\Resources\User\Timeline\TimelineResource;
use App\Http\Resources\Guest\GuestPostResource;
use App\Services\Collection\CollectionPosts;
use App\Support\Guest\GuestContentScope;
use App\Models\Post;
use App\Models\Tag;
use App\Models\TagFollow;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TagController extends Controller
{
    use SupportsApiResponses;

    public function trending(Request $request)
    {
        $request->validate(['limit' => ['nullable', 'integer', 'between:1,50']]);
        $tags = $this->tagQuery($request)
            ->withCount(['posts as recent_posts_count' => function (Builder $posts) {
                $posts->active()->excludeAds()->whereHas('user', fn ($user) => $user->active())->where('posts.created_at', '>=', now()->subDays(7));
            }])
            ->orderByDesc('is_featured')
            ->orderByDesc('recent_posts_count')
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->limit($request->integer('limit', 20))
            ->get();

        return $this->responseSuccess(['data' => TagResource::collection($tags)]);
    }

    public function search(Request $request)
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = app(\App\Services\Tag\TagParser::class)->normalizeName((string) $request->query('q', ''));

        $query = str_replace('_', '\\_', $query);

        $tags = $this->tagQuery($request)
            ->when($query !== '', function (Builder $tags) use ($query) {
                $tags->where(function (Builder $tags) use ($query) {
                    $tags->whereLike('name', '%'.$query.'%')->orWhereLike('slug', '%'.$query.'%')
                        ->orWhereHas('aliases', fn ($aliases) => $aliases->whereLike('name', '%'.$query.'%'));
                });
            })
            ->orderByDesc('is_featured')
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->limit(20)
            ->get();

        return $this->responseSuccess(['data' => TagResource::collection($tags)]);
    }

    public function show(Request $request, string $slug)
    {
        $tag = $this->findActiveTag($slug);
        $this->setFollowing($tag, $request);

        return $this->responseSuccess(['data' => TagResource::make($tag)]);
    }

    public function posts(Request $request, string $slug)
    {
        $tag = $this->findActiveTag($slug);
        $request->validate([
            'sort' => ['nullable', Rule::in(['latest', 'popular'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $viewer = $request->user('sanctum') ?: $request->user();
        $posts = $viewer ? Post::timelineFormatPosts() : GuestContentScope::posts();
        $posts->whereHas('tags', fn ($tags) => $tags->whereKey($tag->id));
        app(CollectionPosts::class)->visibleTo($posts, $viewer);

        if ($request->query('sort') === 'popular') {
            $posts->orderByDesc('comments_count')->orderByDesc('bookmarks_count')->orderByDesc('views_count');
        }

        $page = $posts->orderByDesc('posts.created_at')->orderByDesc('posts.id')
            ->simplePaginate($request->integer('per_page', 20));

        return $this->responseSuccess([
            'data' => $viewer ? TimelineResource::collection($page->getCollection()) : GuestPostResource::collection($page->getCollection()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'has_more' => $page->hasMorePages(),
            ],
        ]);
    }

    public function follow(Request $request, string $slug)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $tag = $this->findActiveTag($slug);

        DB::transaction(function () use ($user, $tag) {
            $tag = Tag::active()->lockForUpdate()->findOrFail($tag->id);
            $follow = TagFollow::firstOrCreate([
                'user_id' => $user->id,
                'tag_id' => $tag->id,
            ]);

            if ($follow->wasRecentlyCreated) {
                $tag->increment('followers_count');
            }
        }, 3);

        return $this->followResponse($tag, true);
    }

    public function unfollow(Request $request, string $slug)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $tag = $this->findTag($slug);

        DB::transaction(function () use ($user, $tag) {
            $tag = Tag::lockForUpdate()->findOrFail($tag->id);
            if (TagFollow::where('user_id', $user->id)->where('tag_id', $tag->id)->delete()) {
                Tag::whereKey($tag->id)->where('followers_count', '>', 0)->decrement('followers_count');
            }
        }, 3);

        return $this->followResponse($tag, false);
    }

    public function mine(Request $request)
    {
        $user = $request->user('sanctum') ?: $request->user();
        $tags = $user->followedTags()->active()->orderBy('name')->get();
        $tags->each(fn (Tag $tag) => $tag->is_following = true);

        return $this->responseSuccess(['data' => TagResource::collection($tags)]);
    }

    private function tagQuery(Request $request): Builder
    {
        $query = Tag::active();
        $user = $request->user('sanctum') ?: $request->user();

        if ($user) {
            $query->withExists([
                'followers as is_following' => fn (Builder $followers) => $followers->whereKey($user->id),
            ]);
        }

        return $query;
    }

    private function findActiveTag(string $slug): Tag
    {
        $tag = $this->findTag($slug);
        abort_unless($tag->status === \App\Enums\Tag\TagStatus::ACTIVE, 404);

        return $tag;
    }

    private function findTag(string $slug): Tag
    {
        $aliasId = DB::table('tag_aliases')->where('slug', $slug)->value('tag_id');

        return Tag::when($aliasId, fn ($query) => $query->whereKey($aliasId),
            fn ($query) => $query->where('slug', $slug))->firstOrFail();
    }

    private function setFollowing(Tag $tag, Request $request): void
    {
        $user = $request->user('sanctum') ?: $request->user();
        if ($user) {
            $tag->is_following = TagFollow::where('user_id', $user->id)->where('tag_id', $tag->id)->exists();
        }
    }

    private function followResponse(Tag $tag, bool $following)
    {
        $tag->refresh();
        $tag->is_following = $following;

        return $this->responseSuccess(['data' => TagResource::make($tag)]);
    }
}
