<?php

namespace App\Http\Controllers\Admin\Post;

use App\Http\Controllers\Controller;
use App\Jobs\SendPostRewardNotification;
use App\Models\Post;
use App\Models\PostReward;
use App\Services\Payment\MinorAmount;
use App\Services\PostReward\PostRewardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PostRewardController extends Controller
{
    public function store(Request $request, int $postId, PostRewardService $service)
    {
        $post = Post::active()->findOrFail($postId);
        $data = $this->validated($request);
        $service->saveDraft($post, (int) me()->id, $data);
        return redirect()->route('admin.posts.show', $postId)->with('status', '奖励草稿已保存。');
    }

    public function update(Request $request, int $postId, PostReward $reward, PostRewardService $service)
    {
        abort_unless((int) $reward->post_id === $postId, 404);
        $post = Post::active()->findOrFail($postId);
        $service->saveDraft($post, (int) me()->id, $this->validated($request), $reward);
        return redirect()->route('admin.posts.show', $postId)->with('status', '奖励草稿已更新。');
    }

    public function pay(int $postId, PostReward $reward, PostRewardService $service)
    {
        abort_unless((int) $reward->post_id === $postId, 404);
        $service->pay($reward, (int) me()->id);
        return redirect()->route('admin.posts.show', $postId)->with('status', '奖励已记入作者 CNY 钱包。');
    }

    public function retryNotification(int $postId, PostReward $reward)
    {
        abort_unless((int) $reward->post_id === $postId && $reward->status === 'paid', 404);
        if (!in_array($reward->notification_status, ['failed', 'queued'], true)) abort(409);
        $reward->update(['notification_status' => 'queued', 'notification_error' => null]);
        try {
            SendPostRewardNotification::dispatch($reward->id)->afterCommit();
        } catch (\Throwable $exception) {
            $reward->update(['notification_status' => 'failed', 'notification_error' => mb_substr($exception->getMessage(), 0, 4000)]);
            Log::error('Post reward notification retry dispatch failed', ['reward_id' => $reward->id, 'exception' => $exception]);
        }
        return redirect()->route('admin.posts.show', $postId)->with('status', '通知已重新提交到队列。');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'amount_yuan' => ['required', 'string', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/D'],
            'reason' => ['required', 'string', 'max:500'],
            'notify_in_app' => ['sometimes', 'boolean'],
            'notify_email' => ['sometimes', 'boolean'],
        ]);
        $data['amount_minor'] = MinorAmount::parse($data['amount_yuan']);
        if ($data['amount_minor'] < 1) {
            throw ValidationException::withMessages(['amount_yuan' => '奖励金额必须大于零。']);
        }
        unset($data['amount_yuan']);
        $data['notify_in_app'] = $request->boolean('notify_in_app');
        $data['notify_email'] = $request->boolean('notify_email');
        return $data;
    }
}
