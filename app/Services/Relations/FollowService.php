<?php

namespace App\Services\Relations;

use App\Enums\User\FollowStatus;
use App\Models\{Follow, User};
use Illuminate\Support\Facades\DB;
use App\Services\Analytics\CreatorAnalyticsRecorder;
use Exception;

class FollowService
{
    private User $followerData;
    private User $followingData;

    /**
     * @param int|User $follower
     * @param int|User $following
     * @throws Exception
     * @return void
     *
     * You can pass either the user ID or the User model instance.
     */

    public function __construct(int|User $follower, int|User $following)
    {
        $this->followerData = $follower instanceof User ? $follower : User::activeById($follower)->first();
        $this->followingData = $following instanceof User ? $following : User::activeById($following)->first();

        if(! $this->followerData || ! $this->followingData) {
            throw new Exception('Follower or following user not found.');
        }
    }

    public function isFollowing(): bool
    {
        return Follow::where([
            'follower_id' => $this->followerData->id,
            'following_id' => $this->followingData->id,
            'status' => FollowStatus::FOLLOWING
        ])->exists();
    }

    public function follow(): Follow
    {
        return DB::transaction(function (): Follow {
            $query = Follow::where([
                'follower_id' => $this->followerData->id,
                'following_id' => $this->followingData->id,
            ]);
            $existing = (clone $query)->lockForUpdate()->first();

            if ($existing) {
                return $existing;
            }

            $status = $this->followingData->permitSettings->followers->onlyApproved()
                ? FollowStatus::REQUESTED
                : FollowStatus::FOLLOWING;

            $inserted = DB::table((new Follow())->getTable())->insertOrIgnore([
                'follower_id' => $this->followerData->id,
                'following_id' => $this->followingData->id,
                'status' => $status->value,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $follow = (clone $query)->lockForUpdate()->firstOrFail();
            $follow->wasRecentlyCreated = $inserted === 1;

            if ($follow->wasRecentlyCreated && $status === FollowStatus::FOLLOWING) {
                $this->followingData->increment('followers_count');
                $this->followerData->increment('following_count');
                $this->recordAfterCommit('follow');
            }

            return $follow;
        }, 3);
    }

    public function accept(): void
    {
        DB::transaction(function (): void {
            $updated = Follow::where('follower_id', $this->followerData->id)
                ->where('following_id', $this->followingData->id)
                ->where('status', FollowStatus::REQUESTED->value)
                ->update(['status' => FollowStatus::FOLLOWING->value]);

            if ($updated === 1) {
                $this->followingData->increment('followers_count');
                $this->followerData->increment('following_count');
                $this->recordAfterCommit('follow');
            }
        }, 3);
    }

    /**
     * 拒绝关注请求：删除 REQUESTED 记录（计数不变，请求阶段未计数）。
     */
    public function decline(): void
    {
        Follow::where([
            'follower_id' => $this->followerData->id,
            'following_id' => $this->followingData->id,
            'status' => FollowStatus::REQUESTED
        ])->delete();
    }

    public function unfollow(): bool
    {
        return DB::transaction(function (): bool {
            $follow = Follow::where([
                'follower_id' => $this->followerData->id,
                'following_id' => $this->followingData->id,
            ])->whereIn('status', [FollowStatus::FOLLOWING->value, FollowStatus::REQUESTED->value])
                ->lockForUpdate()->first();

            if (! $follow) {
                return false;
            }

            $follow->delete();
            if ($follow->status === FollowStatus::FOLLOWING->value) {
                User::where('id', $this->followingData->id)->where('followers_count', '>', 0)->decrement('followers_count');
                User::where('id', $this->followerData->id)->where('following_count', '>', 0)->decrement('following_count');
                $this->recordAfterCommit('unfollow');
            }

            return true;
        }, 3);
    }

    public function status(): ?FollowStatus
    {
        $status = Follow::where([
            'follower_id' => $this->followerData->id,
            'following_id' => $this->followingData->id,
        ])->value('status');

        return $status === null ? null : FollowStatus::tryFrom($status);
    }

    private function recordAfterCommit(string $event): void
    {
        DB::afterCommit(fn () => rescue(fn () => app(CreatorAnalyticsRecorder::class)
            ->recordFollow($this->followingData, $event, $this->followerData->id)));
    }

    public function followRequested(): bool
    {
        return Follow::where([
            'follower_id' => $this->followerData->id,
            'following_id' => $this->followingData->id,
            'status' => FollowStatus::REQUESTED
        ])->exists();
    }

    public function canFollow(): bool
    {
        $blockService = new BlockService($this->followerData, $this->followingData);

        if($blockService->blockedAny()) {
            return false;
        }

        return $this->followerData->id !== $this->followingData->id;
    }
}
