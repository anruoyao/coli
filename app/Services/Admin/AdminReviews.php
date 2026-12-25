<?php

namespace App\Services\Admin;

use App\Enums\User\UserRole;
use App\Models\CreatorWithdrawal;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AdminReviews
{
    public const FILTERS = ['all', 'actionable', 'mine'];

    private const PERMISSIONS = [
        'moderation' => 'admin.moderation.decide',
        'account_status' => 'admin.users.manage',
        'appeal' => 'admin.users.manage',
        'permissions' => 'admin.permissions.manage',
        'withdrawal' => 'admin.finance.manage',
        'creator_withdrawal' => 'admin.finance.manage',
    ];

    public function __construct(
        private ModerationQueue $moderation,
        private AccountOperations $accounts,
        private AdminPermissions $permissions,
        private WithdrawalOperations $withdrawals,
    ) {}

    public function submit(string $action, array $data): bool
    {
        Gate::authorize(self::PERMISSIONS[$action]);

        return DB::transaction(function () use ($action, $data) {
            if (! config('admin_operations.dual_review')) {
                $this->apply($action, $data);

                return true;
            }
            if ($action === 'creator_withdrawal') {
                $withdrawal = CreatorWithdrawal::query()->lockForUpdate()->findOrFail($data['id']);
                abort_unless($withdrawal->status === 'pending' && $this->pendingCreatorWithdrawalReview($withdrawal->id) === null,
                    409, 'This withdrawal was processed or is already under review.');
            }
            $id = DB::table('admin_reviews')->insertGetId([
                'action' => $action, 'payload' => json_encode($data, JSON_THROW_ON_ERROR),
                'requester_id' => me()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            AdminAudit::record('reviews', 'submitted', 'review', $id, ['action' => $action]);

            return false;
        }, 3);
    }

    public function pendingCreatorWithdrawalReview(int $id): ?int
    {
        return DB::table('admin_reviews')->where('action', 'creator_withdrawal')->where('state', 'pending')
            ->where('payload->id', $id)->value('id');
    }

    public function pending(User $actor, string $filter): LengthAwarePaginator
    {
        return $this->pendingFor($actor, $filter)->leftJoin('users', 'users.id', '=', 'admin_reviews.requester_id')
            ->select('admin_reviews.*', 'users.username')->orderBy('admin_reviews.id')->paginate(20)
            ->appends($filter === 'all' ? [] : ['filter' => $filter]);
    }

    public function countActionable(User $actor): int
    {
        return $this->pendingFor($actor, 'actionable')->count();
    }

    private function pendingFor(User $actor, string $filter): Builder
    {
        $actions = array_filter(self::PERMISSIONS, fn ($permission) => $actor->can($permission));

        return DB::table('admin_reviews')->where('state', 'pending')->whereIn('action', array_keys($actions))
            ->when($filter === 'actionable', fn ($query) => $query->where(fn ($other) => $other
                ->whereNull('admin_reviews.requester_id')->orWhere('admin_reviews.requester_id', '!=', $actor->getKey())))
            ->when($filter === 'mine', fn ($query) => $query->where('admin_reviews.requester_id', $actor->getKey()));
    }

    public function resolve(int $id, bool $approve, string $reason): void
    {
        DB::transaction(function () use ($id, $approve, $reason) {
            $query = DB::table('admin_reviews')->where('id', $id);
            $review = (clone $query)->lockForUpdate()->first();
            abort_unless($review && $review->state === 'pending', 404);
            $permission = self::PERMISSIONS[$review->action];
            Gate::authorize($permission);
            abort_if($review->requester_id === me()->id, 403, 'A different administrator must review this request.');
            if ($approve) {
                $actor = User::active()->find($review->requester_id);
                abort_unless($actor && $actor->can($permission), 409, 'The requester no longer has permission.');
                $this->apply($review->action, json_decode($review->payload, true, flags: JSON_THROW_ON_ERROR));
            }
            $state = $approve ? 'approved' : 'rejected';
            $query->update(['state' => $state, 'reviewer_id' => me()->id, 'updated_at' => now()]);
            AdminAudit::record('reviews', $state, 'review', $id, ['action' => $review->action, 'requester_id' => $review->requester_id, 'reason' => $reason]);
        }, 3);
    }

    private function apply(string $action, array $data): void
    {
        match ($action) {
            'moderation' => $this->moderation->decide($data['items'], $data['decision'], $data['level'], $data['category'], $data['reason']),
            'account_status' => $this->accounts->changeStatus($data['ids'], $data['decision'], $data['reason']),
            'appeal' => $this->accounts->resolveAppeal($data['user'], $data['id'], $data['decision'], $data['reason']),
            'permissions' => $this->permissions->replace(UserRole::from($data['role']), $data['permissions'], $data['expected']),
            'withdrawal' => $this->withdrawals->decide($data['id'], $data['decision']),
            'creator_withdrawal' => $this->withdrawals->decideCreator($data['id'], $data['decision'], me(), $data['reason'] ?? null, $data['reference'] ?? null),
        };
    }
}
