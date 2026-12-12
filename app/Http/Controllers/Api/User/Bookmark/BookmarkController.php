<?php

namespace App\Http\Controllers\Api\User\Bookmark;

use App\Models\Post;
use App\Support\ContentFilters;
use App\Models\Product;
use App\Models\JobListing;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Traits\Http\Api\SupportsApiResponses;
use App\Http\Resources\User\Job\JobCollection;
use App\Http\Resources\User\Market\ProductCollection;
use App\Http\Resources\User\Timeline\TimelineResource;

class BookmarkController extends Controller
{
    use SupportsApiResponses;
    
    public function getBookmarks(Request $request)
    {
        $bookmarksType = $request->get('type');
        $bookmarksType = (in_array($bookmarksType, ['posts', 'jobs', 'products'])) ? $bookmarksType : 'posts';

        if($bookmarksType === 'posts') {
            return $this->getPostBookmarks($request);
        }

        else if($bookmarksType === 'jobs') {
            return $this->getJobBookmarks();
        }

        else if($bookmarksType === 'products') {
            return $this->getProductBookmarks();
        }

        return $this->responseSuccess([
            'data' => []
        ]);
    }

    private function getPostBookmarks(Request $request)
    {
        $contentFilters = ContentFilters::validate($request);
        $userId = me()->id;
        $bookmarkedPosts = Post::timelineFormatPosts()->visibleContent($request)->filterContent($contentFilters)
            ->whereHas('bookmarks', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            })
            ->withMax(['bookmarks as bookmarked_at' => function ($query) use ($userId) {
                $query->where('user_id', $userId);
            }], 'created_at')
            ->orderByDesc('bookmarked_at')
            ->orderByDesc('posts.id')
            ->take(300)
            ->get();

        return $this->responseSuccess([
            'data' => TimelineResource::collection($bookmarkedPosts)
        ]);
    }

    private function getJobBookmarks()
    {
        $bookmarkedJobs = JobListing::listable()->withRelations()->whereHas('bookmarks', function($query) {
            $query->where('user_id', me()->id);
        })->take(300)->get();

        return $this->responseSuccess([
            'data' => JobCollection::make($bookmarkedJobs)
        ]);
    }

    private function getProductBookmarks()
    {
        $bookmarkedProducts = Product::listable()->whereHas('bookmarks', function ($query) {
            $query->where('user_id', me()->id);
        })->withRelations()->latest('id')->take(1000)->get();
        
        return $this->responseSuccess([
            'data' => ProductCollection::make($bookmarkedProducts)
        ]);
    }
}
