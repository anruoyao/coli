<?php

namespace App\Http\Middleware;

use App\Enums\Post\ContentRating;
use App\Models\Post;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Response;

class EnsureAgeVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $hashId = $request->route('hashId');
        if (preg_match('#^publication/([^/]+)/?$#D', $request->path(), $matches)) {
            $hashId = $matches[1];
        }

        if ((! $hashId && ! $request->is('nsfw', 'nsfw/*')) || self::isVerified($request)) {
            return $next($request);
        }

        if ($request->is('nsfw', 'nsfw/*')) {
            return self::redirectToGate($request->getRequestUri());
        }

        $post = $hashId ? Post::active()->whereHashId($hashId)
            ->where('content_rating', ContentRating::NSFW)->first() : null;

        return $post ? self::requireForPost($request, $post) : $next($request);
    }

    public static function isVerified(Request $request): bool
    {
        return ($request->hasSession() && in_array($request->session()->get('age_verified'), [1, '1'], true))
            || self::verifiedCookie($request)
            || ($request->user() ?? $request->user('sanctum'))?->age_verified_at !== null;
    }

    public static function requireForPost(Request $request, Post $post): ?Response
    {
        if (! $post->isNsfw() || self::isVerified($request)) {
            return null;
        }

        $redirect = '/publication/'.$post->hash_id;
        if (! $request->is('api/*')) {
            return self::redirectToGate($request->getRequestUri());
        }

        return self::redirectToGate($redirect);
    }

    private static function verifiedCookie(Request $request): bool
    {
        $value = $request->cookie('age_verified');
        if ($request->hasSession() || ! $request->is('api/*')) {
            return $value === '1';
        }

        if (! is_string($value)) {
            return false;
        }

        try {
            return CookieValuePrefix::validate('age_verified', Crypt::decryptString($value), Crypt::getAllKeys()) === '1';
        } catch (DecryptException) {
            return false;
        }
    }

    private static function redirectToGate(string $redirect): Response
    {
        return redirect()->route('age-gate', ['redirect' => $redirect])
            ->header('Cache-Control', 'private, no-store');
    }
}
