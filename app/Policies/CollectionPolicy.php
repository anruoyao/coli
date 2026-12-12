<?php

namespace App\Policies;

use App\Enums\User\UserStatus;
use App\Models\Collection;
use App\Models\User;
use App\Enums\Collection\CollectionVisibility;
use App\Services\CreatorEconomy\CreatorEconomyService;
use Illuminate\Auth\Access\Response;

class CollectionPolicy
{
    public function create(User $user): bool
    {
        return $user->status === UserStatus::ACTIVE;
    }

    public function view(User $user, Collection $collection): Response
    {
        if ($collection->visibility === CollectionVisibility::MEMBERS_ONLY
            && app(CreatorEconomyService::class)->canViewMembersOnly($user, $collection->user_id)) {
            return Response::allow();
        }

        return Collection::visibleTo($user, direct: true)->whereKey($collection->id)->exists()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function update(User $user, Collection $collection): bool
    {
        return $user->id === $collection->user_id && $user->status === UserStatus::ACTIVE;
    }

    public function delete(User $user, Collection $collection): bool
    {
        return $this->update($user, $collection);
    }

    public function publish(User $user, Collection $collection): bool
    {
        return $this->update($user, $collection);
    }
}
