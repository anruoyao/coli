<!DOCTYPE html>
<html data-theme="light" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ __('auth.login_to_cp.title') }} · {{ config('app.name') }}</title>
        @include('layouts.parts.meta')
        @include('layouts.parts.favicons')
        @vite(['resources/css/admin/main.css', config('assets.fonts.sans'), config('assets.fonts.mono')])
        @livewireStyles
    </head>
    <body class="admin-ui admin-auth" data-admin-theme="light">
        <main class="admin-sign-in">
            <a href="{{ url('/') }}" class="admin-brand-link admin-sign-in-brand">
                <span class="admin-brand-mark"><img src="{{ asset('assets/logos/light.png') }}" alt="" width="27" height="27"></span>
                <span class="admin-brand-copy"><strong>{{ config('app.name') }}</strong><small>{{ __('admin/workspace.title') }}</small></span>
            </a>
            <div class="admin-panel admin-sign-in-panel">
                @yield('pageContent')
            </div>
        </main>
        @livewireScripts
    </body>
</html>
