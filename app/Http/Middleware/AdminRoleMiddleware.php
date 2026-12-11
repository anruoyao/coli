<?php

namespace App\Http\Middleware;

use App\Enums\User\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminRoleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('admin.auth.login');
        }

        $hasPermissionMiddleware = collect($request->route()->gatherMiddleware())
            ->contains(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'can:admin.'));

        if (! ($user->isRoot() || $user->isAdmin() || ($user->isModerator() && $hasPermissionMiddleware))) {
            return redirect()->route('admin.auth.login');
        }
        abort_unless($user->status === UserStatus::ACTIVE, 403);

        return $next($request);
    }
}
