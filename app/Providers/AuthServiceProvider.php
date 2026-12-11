<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Admin\AdminPermissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->scoped(AdminPermissions::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        foreach (array_keys(config('admin_operations.permissions')) as $permission) {
            Gate::define('admin.'.$permission, fn (User $user): bool => app(AdminPermissions::class)->allows($user, $permission));
        }
        Gate::define('admin.operations.access', fn (User $user): bool => $user->isRoot() || $user->isAdmin() || $user->isModerator());
        Gate::define('admin.reviews.access', fn (User $user): bool => $user->canAny([
            'admin.moderation.decide', 'admin.users.manage', 'admin.permissions.manage', 'admin.finance.manage',
        ]));
        Gate::define('admin.permissions.manage', fn (User $user): bool => $user->isRoot());
    }
}
