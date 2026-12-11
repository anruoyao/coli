<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Gate::define('admin.cosplay.manage', function (User $user): bool {
            return $user->isAdmin() || $user->isModerator() || $user->isRoot();
        });

        Gate::define('admin.collections.manage', function (User $user): bool {
            return $user->isAdmin() || $user->isModerator() || $user->isRoot();
        });
    }
}
