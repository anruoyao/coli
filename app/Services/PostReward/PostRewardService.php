<?php

namespace App\Services\PostReward;

use App\Enums\Post\PostStatus;
use App\Enums\Wallet\TransactionDirection;
use App\Enums\Wallet\TransactionStatus;
use App\Enums\Wallet\TransactionType;
use App\Jobs\SendPostRewardNotification;
use App\Models\Post;
use App\Models\PostReward;
use App\Models\User;
use App\Models\Wallet;
use App\Services\Payment\MinorAmount;
use App\Services\Admin\AdminAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class PostRewardService
{
    public function saveDraft(Post $post, int $adminId, array $data, ?PostReward $reward = null): PostReward
    {
        return DB::transaction(function () use ($post, $adminId, $data, $reward): PostReward {
            $lockedPost = Post::query()->lockForUpdate()->findOrFail($post->id);
            if ($lockedPost->status !== PostStatus::ACTIVE || $lockedPost->ad_id !== null) {
                throw ValidationException::withMessages(['post' => '奖励仅可用于已发布的非广告作品。']);
            }
            $author = User::query()->whereKey($lockedPost->user_id)->lockForUpdate()->firstOrFail();
            $wallet = Wallet::query()->where('user_id', $author->id)->lockForUpdate()->first();
            if ($wallet === null || strtoupper((string) $wallet->currency) !== 'CNY') {
                throw ValidationException::withMessages(['wallet' => '作者需要拥有可收款的 CNY 钱包。']);
            }
            $before = null;
            if ($reward !== null) {
                $reward = PostReward::query()->lockForUpdate()->findOrFail($reward->id);
                if ($reward->status !== 'pending' || $reward->post_id !== $lockedPost->id) {
                    throw ValidationException::withMessages(['reward' => '已发放奖励不可编辑。']);
                }
                $before = [
                    'amount_minor' => $reward->amount_minor,
                    'reason' => $reward->reason,
                    'notify_in_app' => $reward->notify_in_app,
                    'notify_email' => $reward->notify_email,
                ];
                $reward->update([
                    'amount_minor' => $data['amount_minor'], 'reason' => $data['reason'],
                    'notify_in_app' => $data['notify_in_app'], 'notify_email' => $data['notify_email'],
                    'admin_id' => $adminId,
                ]);
            } else {
                $reward = PostReward::query()->create([
                    'post_id' => $lockedPost->id, 'user_id' => $author->id, 'admin_id' => $adminId,
                    'amount_minor' => $data['amount_minor'], 'reason' => $data['reason'],
                    'notify_in_app' => $data['notify_in_app'], 'notify_email' => $data['notify_email'],
                    'status' => 'pending', 'notification_status' => 'not_queued',
                ]);
            }
            AdminAudit::record('post_rewards', $reward->wasRecentlyCreated ? 'created' : 'draft_updated', 'post_reward', $reward->id, [
                'post_id' => $lockedPost->id, 'user_id' => $author->id, 'amount_minor' => $reward->amount_minor,
                'reason' => $reward->reason, 'before' => $before,
            ]);
            return $reward->fresh();
        }, 3);
    }

    public function pay(PostReward $reward, int $adminId): PostReward
    {
        $newlyPaid = false;
        $paid = DB::transaction(function () use ($reward, $adminId, &$newlyPaid): PostReward {
            $snapshot = PostReward::query()->findOrFail($reward->id);
            $post = Post::query()->lockForUpdate()->findOrFail($snapshot->post_id);
            $user = User::query()->whereKey($snapshot->user_id)->lockForUpdate()->firstOrFail();
            $wallet = Wallet::query()->where('user_id', $user->id)->lockForUpdate()->first();
            $reward = PostReward::query()->lockForUpdate()->findOrFail($snapshot->id);
            if ($reward->status === 'paid') return $reward;
            if ($reward->status !== 'pending' || $reward->amount_minor < 1 || $reward->post_id !== $post->id || $reward->user_id !== $user->id) {
                throw ValidationException::withMessages(['reward' => '奖励状态或金额无效。']);
            }
            if ($post->status !== PostStatus::ACTIVE || $post->ad_id !== null || $wallet === null || strtoupper((string) $wallet->currency) !== 'CNY') {
                throw ValidationException::withMessages(['wallet' => '作品或作者 CNY 钱包当前不可收款。']);
            }
            $reference = 'post_reward:' . $reward->id;
            $existing = $wallet->transactions()->where('transaction_type', TransactionType::PAYMENT)
                ->where('direction', TransactionDirection::INCOMING)->where('metadata->source', 'post_reward')
                ->where('metadata->reference_id', $reference)->lockForUpdate()->first();
            $transaction = $existing;
            if ($transaction === null) {
                $balance = MinorAmount::parse((string) $wallet->getRawOriginal('balance'));
                if ($reward->amount_minor > MinorAmount::WALLET_MAX - $balance) {
                    throw ValidationException::withMessages(['amount_yuan' => '奖励金额超过钱包可用余额上限。']);
                }
                $wallet->update(['balance' => MinorAmount::decimal($balance + $reward->amount_minor)]);
                $transaction = $wallet->transactions()->create([
                    'amount' => MinorAmount::decimal($reward->amount_minor),
                    'transaction_type' => TransactionType::PAYMENT, 'status' => TransactionStatus::COMPLETED,
                    'direction' => TransactionDirection::INCOMING, 'commission' => 0,
                    'currency' => 'CNY', 'metadata' => ['source' => 'post_reward', 'reference_id' => $reference,
                        'post_id' => $post->id, 'post_reward_id' => $reward->id],
                ]);
            }
            $hasNotification = $reward->notify_in_app || $reward->notify_email;
            $newlyPaid = $hasNotification;
            $reward->update(['status' => 'paid', 'paid_at' => now(), 'paid_by' => $adminId,
                'notification_status' => $hasNotification ? 'queued' : 'not_requested', 'notification_error' => null]);
            AdminAudit::record('post_rewards', 'paid', 'post_reward', $reward->id, [
                'post_id' => $post->id, 'user_id' => $user->id, 'amount_minor' => $reward->amount_minor,
                'wallet_transaction_id' => $transaction->id,
            ]);
            return $reward->fresh();
        }, 3);

        if ($newlyPaid) {
            try {
                SendPostRewardNotification::dispatch($paid->id)->afterCommit();
            } catch (\Throwable $exception) {
                $paid->update(['notification_status' => 'failed', 'notification_error' => mb_substr($exception->getMessage(), 0, 4000)]);
                Log::error('Post reward notification dispatch failed', ['reward_id' => $paid->id, 'exception' => $exception]);
            }
        }

        return $paid;
    }
}
