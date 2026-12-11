<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminRoleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $isAdmin = auth_check() && (me()->isAdmin() || me()->isRoot());
        $isCollectionModerator = auth_check() && me()->isModerator() && $request->routeIs('admin.collections.*');

        if (! $isAdmin && ! $isCollectionModerator) {
            return redirect()->route('admin.auth.login');
        }

        return $next($request);
    }
}
