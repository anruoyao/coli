@php($adminTheme = session('admin.theme', theme_name()) ?: 'dark')
<!DOCTYPE html>
<html data-theme="{{ $adminTheme }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name') }}</title>

        @include('layouts.parts.meta')
        @include('layouts.parts.favicons')

        @vite([
            $adminTheme === 'dark' ? 'resources/css/admin/dark/main.css' : 'resources/css/admin/main.css',
            'resources/js/admin/main.js',
            'resources/js/mpa/rich.editor.js',
            'resources/css/mpa/rich.editor.css',
            config('assets.fonts.sans'),
            config('assets.fonts.mono')
        ])
        @stack('styles')
        @stack('scripts')
        @livewireStyles
    </head>
    <body class="admin-ui" data-admin-theme="{{ $adminTheme }}">
        <a class="admin-skip" href="#admin-main">Skip to content</a>
        @include('adminLayout::parts.sidebar')
        <div class="admin-shell">
            @include('adminLayout::parts.header')
            <main class="admin-main" id="admin-main" tabindex="-1">
                <x-messages.primary />
                @include('admin::operations.notices')
                @yield('pageContent')
            </main>
        </div>
        <x-modals.confirm.confirm />
        @include('adminLayout::parts.shortcuts')
        @livewireScripts
    </body>
</html>
