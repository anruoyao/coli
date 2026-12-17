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

namespace App\Http\Controllers\Api\User\Relations;

use App\Constants\Notifications;
use App\Constants\Relationship;
use App\Enums\User\FollowStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\User\Follows\FollowAcceptNotification;
use App\Notifications\User\Follows\FollowRequestNotification;
use App\Notifications\User\Follows\NewFollowerNotification;
use App\Services\Relations\FollowService;
use App\Services\Notification\NotificationBatcher;
use App\Traits\Http\Api\SupportsApiResponses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowsController extends Controller
{
    use SupportsApiResponses;

    public function followUser(Request $request)
    {
        $request->validate(['follow' => ['sometimes', 'required', 'boolean']]);
        $userId = $request->integer('id', 0);
        $userData = User::activeById($userId)->first();

        if (! $userData) {
            return $this->responseResourceNotFoundError('User', $userId);
        }

        $actor = me();
        $followService = new FollowService($actor, $userData);
        $explicit = $request->has('follow');
        // Existing clients omit the desired state and still toggle.
        $shouldFollow = $explicit ? $request->boolean('follow') : ! in_array(
            $followService->status(), [FollowStatus::FOLLOWING, FollowStatus::REQUESTED], true
        );

        if ($shouldFollow) {
            if ($followService->canFollow()) {
                $follow = $followService->follow();
                if ($follow->wasRecentlyCreated) {
                    $this->notifyNewFollow($userData, $actor->id, FollowStatus::from($follow->status));
                }
            } elseif ($explicit) {
                return $this->responseError(['message' => __('api/follow.unavailable')], 403);
            }
        } elseif ($followService->unfollow()) {
            rescue(fn () => NotificationBatcher::revokeSocial(
                $userData,
                $actor->id,
                'follow',
                $actor->id,
                ['user.followed', 'user.followed-requested']
            ));
        }

        $status = $followService->status();

        return $this->responseSuccess([
            'data' => [
                'relationship' => [
                    Relationship::FOLLOW_GROUP => [
                        Relationship::FOLLOWING => $status === FollowStatus::FOLLOWING,
                        Relationship::REQUESTED => $status === FollowStatus::REQUESTED,
                    ]
                ]
            ]
        ]);
    }

    private function notifyNewFollow(User $target, int $actorId, FollowStatus $status): void
    {
        $requested = $status === FollowStatus::REQUESTED;
        $type = $requested ? 'user.followed-requested' : 'user.followed';

        // Delivery is independent of the saved relationship; report failures without turning it into a failed write.
        rescue(fn () => NotificationBatcher::add($target->id, $actorId, 'follow', $actorId, $type));
        rescue(fn () => $target->notify($requested ? new FollowRequestNotification() : new NewFollowerNotification()));
    }

    public function acceptFollowRequest(Request $request)
    {
        $userId = $request->integer('id', 0);

        $userData = User::activeById($userId)->first();

        if($userData) {
            $followService = new FollowService($userData, me());
            $followService->accept();

            // 清理该请求者发给我的「关注请求」通知，避免刷新后残留幽灵请求
            $this->clearFollowRequestNotifications($userData->id);

            $userData->notify(new FollowAcceptNotification());

            return $this->responseSuccess([
                'data' => null
            ]);
        }

        return $this->responseResourceNotFoundError('User', $userId);
    }

    public function declineFollowRequest(Request $request)
    {
        $userId = $request->integer('id', 0);

        $userData = User::activeById($userId)->first();

        if($userData) {
            $followService = new FollowService($userData, me());
            $followService->decline();

            // 清理该请求者发给我的「关注请求」通知，避免刷新后残留幽灵请求
            $this->clearFollowRequestNotifications($userData->id);

            return $this->responseSuccess([
                'data' => null
            ]);
        }

        return $this->responseResourceNotFoundError('User', $userId);
    }

    /**
     * 删除某个请求者发给当前用户的所有「关注请求」通知。
     */
    private function clearFollowRequestNotifications(int $requesterUserId): void
    {
        DB::table('notifications')
            ->where('notifiable_id', me()->id)
            ->where('type', Notifications::FOLLOWED_REQUESTED)
            ->whereJsonContains('data->actor->id', $requesterUserId)
            ->delete();
    }
}
