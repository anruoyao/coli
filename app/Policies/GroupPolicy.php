<?php

namespace App\Policies;

use App\Enums\Chat\GroupStatus;
use App\Enums\Chat\GroupVisibility;
use App\Models\User;
use App\Models\Group;

class GroupPolicy
{
    public function view(User $user, Group $groupData): bool
    {
        if ($groupData->user_id === $user->id || $user->isRoot()) {
            return true;
        }

        if ($groupData->status === GroupStatus::ACTIVE && $groupData->visibility === GroupVisibility::PUBLIC) {
            return true;
        }

        // A hidden group or unpublished draft requires an explicit membership or invitation.
        return $groupData->chat->isParticipant($user->id) || $groupData->chat->isInvited($user->id);
    }

    public function edit(User $user, Group $groupData) {
        return $groupData->user_id === $user->id || $user->isRoot();
    }

    public function update(User $user, Group $groupData) {
        return $groupData->user_id === $user->id || $user->isRoot();
    }

    public function delete(User $user, Group $groupData) {
        return $groupData->user_id === $user->id || $user->isRoot();
    }

    public function leave(User $user, Group $groupData) {
        // Do not let user leave the group if he is the owner.

        return $groupData->user_id !== $user->id && $groupData->chat->isParticipant($user->id);
    }
}
