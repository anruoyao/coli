<?php

namespace App\Services\Admin;

use App\Enums\User\FollowStatus;
use App\Models\AdminConfigChangeLog;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UserOverview
{
    public function users(array $filters): Builder
    {
        return User::onboarded()
            ->when(isset($filters['type']) && $filters['type'] !== 'all', fn ($query) => $query->where('type', $filters['type']))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['search'] ?? null, function ($query, $search) {
                $term = '%'.$search.'%';
                $query->where(fn ($query) => $query->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)
                    ->orWhere('username', 'like', $term)->orWhere('bio', 'like', $term)->orWhere('email', 'like', $term));
            });
    }

    public function detail(int $id, string $section): array
    {
        $user = User::onboarded()->withCount([
            'posts' => fn ($query) => $query->active()->excludeAds(), 'collections',
            'followers' => fn ($query) => $query->where('status', FollowStatus::FOLLOWING),
        ])->findOrFail($id);
        if ($section === 'finance') {
            Gate::authorize('admin.finance.view');
            $user->load('wallet');
        }
        $rows = match ($section) {
            'posts' => $user->posts()->excludeAds()->with('cosplayWork.character:id,name')->latest('id')->paginate(15),
            'collections' => $user->collections()->latest('id')->paginate(15),
            'finance' => $user->wallet?->transactions()->latest('id')->paginate(10, ['*'], 'transactions_page'),
            'reports' => $this->reports($user)->with('reporter:id,username')->latest('id')->paginate(15),
            'devices' => $user->devices()->orderByDesc('last_online')->paginate(10, ['id', 'platform', 'browser', 'ip_address', 'last_online', 'is_terminated'], 'devices_page'),
            'history' => $this->history($user)->with('admin:id,username')->latest('id')->paginate(15),
            'appeals' => DB::table('admin_account_appeals')->where('user_id', $id)->latest('id')->paginate(10),
        };

        return [
            'userData' => $user, 'section' => $section, 'rows' => $rows?->withQueryString(),
            'cashouts' => $section === 'finance' ? $user->cashouts()->latest('id')->paginate(10, ['*'], 'cashouts_page')->withQueryString() : null,
            'payments' => $section === 'finance' ? $user->payments()->latest('id')->paginate(10, ['*'], 'payments_page')->withQueryString() : null,
            'sessions' => $section === 'devices' ? DB::table('presence_sessions')->where('user_id', $id)->latest('last_seen_at')
                ->paginate(10, ['platform', 'platform_detail', 'started_at', 'last_seen_at', 'ip_address'], 'sessions_page')->withQueryString() : null,
        ];
    }

    private function history(User $user): Builder
    {
        return AdminConfigChangeLog::where(fn ($query) => $query
            ->where(fn ($subject) => $subject->where('subject_type', 'user')->where('subject_id', $user->id))
            ->orWhere(fn ($subject) => $subject->where('subject_type', 'post')->where(fn ($post) => $post
                ->whereIn('subject_id', $user->posts()->select('posts.id'))->orWhere('changes->user_id', $user->id)))
            ->orWhere(fn ($subject) => $subject->where('subject_type', 'collection')->whereIn('subject_id', $user->collections()->withTrashed()->select('collections.id')))
            ->orWhere(fn ($subject) => $subject->where('subject_type', 'cashout')->where('changes->user_id', $user->id)));
    }

    private function reports(User $user): Builder
    {
        return Report::where(fn ($query) => $query->where('reporter_id', $user->id)
            ->orWhere(fn ($target) => $target->where('reportable_type', $user->getMorphClass())->where('reportable_id', $user->id))
            ->orWhere(fn ($target) => $target->where('reportable_type', (new Post())->getMorphClass())
                ->whereIn('reportable_id', $user->posts()->select('posts.id')))
            ->orWhere(fn ($target) => $target->where('reportable_type', (new Comment())->getMorphClass())
                ->whereIn('reportable_id', Comment::where('user_id', $user->id)->select('id'))));
    }
}
