<?php

namespace App\Http\Controllers\Admin\User;

use App\Models\User;
use App\Enums\User\UserType;
use App\Support\Views\Flash;
use Illuminate\Http\Request;
use App\Enums\User\ASRStatus;
use App\Http\Controllers\Controller;
use App\Actions\User\DeleteUserAction;
use App\Services\Admin\AdminAudit;
use App\Services\Admin\AdminReviews;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function show(int $userId)
    {
        $userData = $this->fetchUserById($userId);

        $authorshipRequest = $userData->authorshipRequest()->pending()->first();

        return view('admin::users.show.index', [
            'userData' => $userData,
            'authorshipRequest' => $authorshipRequest
        ]);
    }

    public function wallet(int $userId)
    {
        $userData = $this->fetchUserById($userId);

        return view('admin::users.wallet.index', [
            'userData' => $userData
        ]);
    }

    public function destroy(int $userId)
    {
        $userData = $this->fetchUserById($userId);

        if (me()->id === $userData->id || $userData->isRoot() || $userData->isAdmin()) {
            return redirect()->route('admin.users.index')->with('flashMessage', (new Flash(content: __('admin/flash.user.delete_self')))->get());
        }

        AdminAudit::record('users', 'delete_requested', 'user', $userId);
        (new DeleteUserAction($userData))->execute();
        abort_if(User::whereKey($userId)->exists(), 409, __('admin/ops_ui.users.deletion_incomplete'));
        AdminAudit::record('users', 'deleted', 'user', $userId);

        return redirect()->route('admin.users.index')->with('flashMessage', (new Flash(content: __('admin/flash.user.delete_success')))->get());
    }

    public function authorize(int $userId)
    {
        return $this->updateAccount($userId, 'authorize', 'authorize_success', ['type' => UserType::AUTHOR],
            fn (User $user) => $user->authorshipRequest()->delete());
    }

    public function unauthorize(int $userId)
    {
        return $this->updateAccount($userId, 'unauthorize', 'unauthorize_success', ['type' => UserType::READER]);
    }

    public function rejectAuthorization(int $userId)
    {
        return $this->updateAccount($userId, 'reject_authorship', 'authorize_reject', ['type' => UserType::READER],
            fn (User $user) => $user->authorshipRequest()->update(['status' => ASRStatus::REJECTED]));
    }

    public function verify(int $userId)
    {
        return $this->updateAccount($userId, 'verify', 'verify_success', ['verified' => true]);
    }

    public function unverify(int $userId)
    {
        return $this->updateAccount($userId, 'unverify', 'unverify_success', ['verified' => false]);
    }

    public function block(Request $request, int $userId, AdminReviews $reviews)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);
        $applied = $reviews->submit('account_status', ['ids' => [$userId], 'decision' => 'ban', 'reason' => $data['reason'] ?? 'Admin ban']);

        return redirect()->route('admin.users.overview', $userId)
            ->with('admin_notice', __($applied ? 'admin/ops_ui.users.banned' : 'admin/ops_ui.reviews.submitted'));
    }

    public function unblock(int $userId, AdminReviews $reviews)
    {
        $applied = $reviews->submit('account_status', ['ids' => [$userId], 'decision' => 'unban', 'reason' => 'Admin unban']);

        return redirect()->route('admin.users.overview', $userId)
            ->with('admin_notice', __($applied ? 'admin/ops_ui.users.unbanned' : 'admin/ops_ui.reviews.submitted'));
    }

    private function updateAccount(int $userId, string $action, string $message, array $attributes, ?callable $after = null)
    {
        DB::transaction(function () use ($userId, $action, $attributes, $after) {
            $user = User::onboarded()->lockForUpdate()->findOrFail($userId);
            abort_if(! me()->isRoot() && ($user->isRoot() || ($user->isAdmin() && ! me()->isAdmin())), 403);
            $before = $user->only(array_keys($attributes));
            $user->update($attributes);
            if ($after) {
                $after($user);
            }
            AdminAudit::record('users', $action, 'user', $userId, ['before' => $before, 'after' => $attributes]);
        }, 3);

        return redirect()->route('admin.users.show', $userId)->with('flashMessage', (new Flash(content: __('admin/flash.user.'.$message)))->get());
    }

    private function fetchUserById(int $userId)
    {
        return User::onboarded()->findOrFail($userId);
    }
}
