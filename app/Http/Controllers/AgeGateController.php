<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class AgeGateController extends Controller
{
    public function show(Request $request)
    {
        $redirect = $this->safeRedirect($request->query('redirect'));

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'error',
                'code' => 403,
                'message' => __('compliance.age_title'),
                'age_gate_url' => route('age-gate', ['redirect' => $redirect], false),
            ], 403)->header('Cache-Control', 'private, no-store');
        }

        return response()->view('age-gate', compact('redirect'))->header('Cache-Control', 'private, no-store');
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'confirm' => ['accepted'],
        ]);

        $redirect = $this->safeRedirect($request->input('redirect'));
        $request->session()->put('age_verified', 1);

        if ($request->user()) {
            $request->user()->forceFill(['age_verified_at' => now()])->save();
        }

        Cookie::queue(Cookie::make(
            'age_verified',
            '1',
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax'
        ));

        return redirect()->to($redirect);
    }

    private function safeRedirect(mixed $redirect): string
    {
        $decoded = is_string($redirect) ? rawurldecode($redirect) : '';
        if (! str_starts_with($decoded, '/') || str_starts_with($decoded, '//')
            || str_contains($decoded, '\\') || preg_match('/[[:cntrl:]]/', $decoded)) {
            return '/';
        }

        return $redirect;
    }
}
