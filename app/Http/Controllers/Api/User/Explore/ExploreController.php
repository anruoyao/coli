<?php
/*
|--------------------------------------------------------------------------
| ColibriPlus - The Social Network Web Application.
|--------------------------------------------------------------------------
| Author: Mansur Terla. Full-Stack Web Developer, UI/UX Designer.
| Website: www.terla.me
| E-mail: mansurtl.contact@gmail.com
| Instagram: @mansur_terla
| Telegram: @mansurtl_contact
|--------------------------------------------------------------------------
| Copyright (c)  ColibriPlus. All rights reserved.
|--------------------------------------------------------------------------
*/

namespace App\Http\Controllers\Api\User\Explore;

use App\Models\Post;
use App\Models\User;
use App\Enums\Post\PostStatus;
use App\Enums\Cosplay\EntryStatus;
use Illuminate\Http\Request;
use App\Actions\Ad\AdShowAction;
use App\Database\Configs\Table;
use App\Http\Controllers\Controller;
use App\Services\Ad\AdFeedInjectionService;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Http\Resources\User\People\PeopleCollection;
use App\Http\Resources\User\Timeline\TimelineCollection;
use App\Traits\Http\Controllers\Api\User\Explore\ValidatesPeopleFilters;

class ExploreController extends Controller
{
    use SupportsApiResponses,
        ValidatesPeopleFilters;

    private $filter = [];
    private $me = null;

    public function __construct()
    {
        $this->me = me();
    }

    public function getPeople(Request $request)
    {
        $filterOptions = $this->getValidatedFilters($request);

        $people = User::active()->author()->excludeSelf()->whereNotIn('id', function ($query) {
            $query->select('following_id')->from(Table::FOLLOWS)->where('follower_id', me()->id);
        })->whereNotIn('id', function($query) {
            $query->select('blocked_id')->from(Table::BLOCKS)->where('blocker_id', me()->id);
        })->whereNotIn('id', function($query) {
            $query->select('blocker_id')->from(Table::BLOCKS)->where('blocked_id', me()->id);
        })->unless(empty($filterOptions['query']), function ($query) use ($filterOptions) {
            $query->where(function($query) use ($filterOptions) {
                $query->whereLike('username', "%{$filterOptions['query']}%")
                    ->orWhereLike('first_name', "%{$filterOptions['query']}%")
                    ->orWhereLike('last_name', "%{$filterOptions['query']}%")
                    ->orWhereLike('city', "%{$filterOptions['query']}%")
                    ->orWhereLike('caption', "%{$filterOptions['query']}%")
                    ->orWhereLike('bio', "%{$filterOptions['query']}%");
            });
        })
        ->orderByDesc('followers_count')
        ->orderByDesc('publications_count')
        ->simplePaginateManual(30, (! empty($filterOptions['page']) ? $filterOptions['page'] : 1));

        return $this->responseSuccess([
            'data' => PeopleCollection::make($people->items())
        ]);
    }

    public function getPosts(Request $request)
    {
        $request->validate([
            'filter' => ['sometimes', 'array'],
            'filter.query' => ['nullable', 'string', 'max:255'],
            'filter.type' => ['nullable', 'in:text,image,video,gif,audio,document,poll'],
            'filter.character_id' => ['nullable', 'integer', 'min:1'],
            'filter.series_id' => ['nullable', 'integer', 'min:1'],
            'filter.source' => ['nullable', 'in:tags'],
            'filter.sort' => ['nullable', 'in:latest,popular'],
            'filter.page' => ['sometimes', 'integer', 'between:1,1000000'],
        ]);
        $filter = $request->array('filter');
        $keyword = trim($filter['query'] ?? '');
        $filtered = $keyword !== '' || !empty($filter['type']) || !empty($filter['character_id'])
            || !empty($filter['series_id']) || isset($filter['sort']) || ($filter['source'] ?? null) === 'tags';

        $this->filter['page'] = data_get_integer($filter, 'page', 1);
        $this->filter['onset'] = data_get_integer($filter, 'onset', 0);

        $feedORMQuery = Post::timelineFormatPosts()
            ->excludeAds()
            ->when(($filter['source'] ?? null) === 'tags', fn ($posts) => $posts
                ->whereHas('user', fn ($user) => $user->active())
                ->whereHas('tags', fn ($tags) => $tags->active()
                    ->whereHas('followers', fn ($users) => $users->whereKey($this->me->id))))
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->whereLike('content', '%'.$keyword.'%')
                        ->orWhereHas('user', fn ($user) => $user->whereLike('username', '%'.$keyword.'%')
                            ->orWhereLike('first_name', '%'.$keyword.'%')->orWhereLike('last_name', '%'.$keyword.'%'))
                        ->orWhereHas('cosplayWork.character', fn ($character) => $character->where('status', EntryStatus::ACTIVE)
                            ->whereLike('name', '%'.$keyword.'%'))
                        ->orWhereHas('cosplayWork.series', fn ($series) => $series->where('status', EntryStatus::ACTIVE)
                            ->whereLike('name', '%'.$keyword.'%'));
                });
            })
            ->when(!empty($filter['type']), fn ($query) => $query->where('type', $filter['type']))
            ->when(!empty($filter['character_id']), fn ($query) => $query->whereHas('cosplayWork.character',
                fn ($character) => $character->whereKey($filter['character_id'])->where('status', EntryStatus::ACTIVE)))
            ->when(!empty($filter['series_id']), fn ($query) => $query->whereHas('cosplayWork.series',
                fn ($series) => $series->whereKey($filter['series_id'])->where('status', EntryStatus::ACTIVE)))
            ->when(! empty($this->filter['onset']), function($query) {
                $query->where('id', '>', $this->filter['onset']);
            })->when((! $this->me->isRoot()), function($query) {
                $query->where(function($query) {
                    $query->where('user_id', $this->me->id)->orWhereHas('user', function($u) {
                        $u->author();
                    });
                });
            })
            ->whereNotIn('user_id', function($query) {
                $query->select('blocked_id')->from(Table::BLOCKS)->where('blocker_id', me()->id);
            })->whereNotIn('user_id', function($query) {
                $query->select('blocker_id')->from(Table::BLOCKS)->where('blocked_id', me()->id);
            })
            ->when(($filter['sort'] ?? null) === 'popular', function ($query) {
                $query->orderByDesc('comments_count')->orderByDesc('bookmarks_count')->orderByDesc('views_count');
            })
            ->orderBy('created_at', 'desc')
            ->orderBy('comments_count', 'desc')
            ->orderBy('bookmarks_count', 'desc')
            ->orderBy('views_count', 'desc')
            ->orderBy('quotes_count', 'desc')->orderByDesc('id');

        // 与关注时间线一致：把自己的视频处理中帖子并入推荐流（前端显示“处理中”提示）
        $processingPosts = !$filtered && $this->filter['page'] === 1
            ? $this->me->posts()->where('status', PostStatus::PROCESSING_VIDEO)->get()
            : collect();

        $page = $feedORMQuery->simplePaginateManual(config('post.paginate_per'), $this->filter['page']);
        $timelinePosts = $page->getCollection();

        $timelinePosts = $processingPosts->merge($timelinePosts);

        // 原生广告：推荐流同样槽位注入影子帖 + 曝光计费
        $injectedAds = $filtered ? collect() : app(AdFeedInjectionService::class)->inject(
            $timelinePosts,
            isOnset: ! empty($this->filter['onset'])
        );

        foreach ($injectedAds as $adData) {
            defer(fn () => (new AdShowAction($adData))->execute());
        }

        return $this->responseSuccess([
            'data' => TimelineCollection::make($timelinePosts),
            'meta' => ['current_page' => $page->currentPage(), 'has_more' => $page->hasMorePages()]
        ]);
    }
}
