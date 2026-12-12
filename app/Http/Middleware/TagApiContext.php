<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TagApiContext
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user('sanctum')) {
            Auth::shouldUse('sanctum');
        }

        $response = app(UserStatusMiddleware::class)->handle($request, $next);
        if ($response instanceof JsonResponse && $response->getStatusCode() >= 400) {
            $response->setData(array_merge([
                'status' => 'error',
                'code' => $response->getStatusCode(),
            ], $response->getData(true)));
        }

        return $response;
    }
}
