<?php

namespace App\Services\Admin;

use App\Enums\User\UserStatus;
use App\Events\Admin\User\UserStatusChangedEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

class AccountOperations
{
    public function changeStatus(array $ids, string $decision, string $reason): void
    {
        $users = User::onboarded()->whereKey($ids)->orderBy('id')->lockForUpdate()->get();
        abort_unless($users->count() === count($ids), 404);
        $status = $decision === 'ban' ? UserStatus::BLOCKED : UserStatus::ACTIVE;
        foreach ($users as $user) {
            abort_if($user->isRoot() || $user->isAdmin() || $user->id === me()->id, 403);
            abort_unless($decision === 'ban' ? $user->status === UserStatus::ACTIVE
                : in_array($user->status, [UserStatus::BLOCKED, UserStatus::SUSPENDED], true), 409, 'An account status changed. Reload and try again.');
            $before = $user->status->value;
            $user->update(['status' => $status, 'status_reason' => $decision === 'ban' ? $reason : null]);
            AdminAudit::record('users', $decision, 'user', $user->id, ['before' => $before, 'after' => $status->value, 'reason' => $reason]);
            DB::afterCommit(function () use ($user, $status) {
                try {
                    UserStatusChangedEvent::dispatch($user, $status, $user->status_reason);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
        }
    }

    public function openAppeal(int $userId, string $message): void
    {
        DB::transaction(function () use ($userId, $message) {
            $user = User::onboarded()->lockForUpdate()->findOrFail($userId);
            abort_unless(in_array($user->status, [UserStatus::BLOCKED, UserStatus::SUSPENDED], true), 409);
            $appeals = DB::table('admin_account_appeals');
            abort_if((clone $appeals)->where('user_id', $userId)->where('status', 'pending')->exists(), 409, 'An appeal is already open.');
            $id = $appeals->insertGetId(['user_id' => $userId, 'message' => $message, 'created_at' => now(), 'updated_at' => now()]);
            AdminAudit::record('users', 'appeal_opened', 'user', $userId, ['appeal_id' => $id]);
        }, 3);
    }

    public function resolveAppeal(int $userId, int $id, string $decision, string $reason): void
    {
        User::onboarded()->lockForUpdate()->findOrFail($userId);
        $appeal = DB::table('admin_account_appeals')->where('id', $id)->where('user_id', $userId)->where('status', 'pending');
        abort_unless($appeal->update([
            'status' => $decision, 'resolution' => $reason, 'reviewer_id' => me()->id, 'updated_at' => now(),
        ]) === 1, 409, 'The appeal is already closed or unavailable.');
        if ($decision === 'accepted') {
            $this->changeStatus([$userId], 'unban', $reason);
        }
        AdminAudit::record('users', 'appeal_'.$decision, 'user', $userId, ['appeal_id' => $id, 'reason' => $reason]);
    }
}
