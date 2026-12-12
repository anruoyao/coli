<!DOCTYPE html>
<html data-theme="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ __('auth.login_to_cp.title') }} · {{ config('app.name') }}</title>
        @include('layouts.parts.meta')
        @include('layouts.parts.favicons')
        @vite(['resources/css/admin/dark/main.css', config('assets.fonts.sans'), config('assets.fonts.mono')])
        @livewireStyles
    </head>
    <body class="admin-ui" data-admin-theme="dark">
        <main class="admin-sign-in">
            <a href="{{ url('/') }}" class="admin-sign-in-brand"><img class="h-6" src="{{ asset('assets/logos/dark.png') }}" alt="{{ config('app.name') }}"></a>
            <div class="admin-panel">
                @yield('pageContent')
            </div>
        </main>
        @livewireScripts
    </body>
</html>
