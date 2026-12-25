<?php

namespace App\Http\Controllers\Admin\Post;

use App\Models\Post;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Facades\DB;
use App\Enums\Pin\PinType;
use App\Support\Views\Flash;
use Illuminate\Http\Request;
use App\Enums\Pin\PinContent;
use App\Http\Controllers\Controller;
use App\Actions\Post\DeletePostAction;
use App\Models\PostReward;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $posts = Post::active()->with(['user'])->withCount('media')->latest()->paginate(10);

        return view('admin::posts.index.index', [
            'posts' => $posts
        ]);
    }

    public function show(int $postId)
    {
        $postData = $this->fetchPostDataOrFail($postId);

        $isPinnedGlobal = $postData->isPinnedGlobal();

        return view('admin::posts.show.index', [
            'postData' => $postData,
            'isPinnedGlobal' => $isPinnedGlobal,
            'postRewards' => PostReward::query()->where('post_id', $postId)->with(['admin', 'paidBy'])->latest()->get(),
        ]);
    }

    public function destroy(int $postId)
    {
        $postData = Post::active()->findOrFail($postId);

        abort_if(config('admin_operations.dual_review') && $postData->moderation_queued_at, 409, __('admin/ops_ui.reviews.complete_in_workbench'));
        AdminAudit::record('posts', 'delete_requested', 'post', $postId, ['user_id' => $postData->user_id]);
        $deletedPosts = (new DeletePostAction($postData))->execute();
        DeletePostAction::decrementPublicationCounts($deletedPosts);
        AdminAudit::record('posts', 'deleted', 'post', $postId, ['user_id' => $postData->user_id, 'deleted_count' => count($deletedPosts)]);

        return redirect()->route('admin.posts.index')->with('flashMessage', (new Flash(content: __('admin/flash.post.delete_success')))->get());
    }

    public function pin(int $postId)
    {
        DB::transaction(function () use ($postId) {
            $post = Post::active()->lockForUpdate()->findOrFail($postId);
            abort_if($post->isPinnedGlobal(), 404);
            $post->pins()->create(['type' => PinType::GLOBAL, 'user_id' => me()->id, 'content_type' => PinContent::POST]);
            AdminAudit::record('posts', 'pinned', 'post', $postId);
        }, 3);

        return redirect()->route('admin.posts.show', $postId)->with('flashMessage', (new Flash(content: __('admin/flash.post.pin_success')))->get());
    }

    public function unpin(int $postId)
    {
        DB::transaction(function () use ($postId) {
            $post = Post::active()->lockForUpdate()->findOrFail($postId);
            if ($post->pins()->where('type', PinType::GLOBAL)->delete()) {
                AdminAudit::record('posts', 'unpinned', 'post', $postId);
            }
        }, 3);

        return redirect()->route('admin.posts.show', $postId)->with('flashMessage', (new Flash(content: __('admin/flash.post.unpin_success')))->get());
    }


    private function fetchPostDataOrFail(int $postId)
    {
        return Post::active()->with(['user', 'media'])->withCount('media')->findOrFail($postId);
    }
}
