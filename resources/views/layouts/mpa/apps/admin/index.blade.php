@php($adminNavigation = app(\App\Services\Admin\WorkspaceNavigation::class)->build(me(), request()->route()?->getName()))
<!DOCTYPE html>
<html data-theme="light" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $adminNavigation['current']['label'] ?? __('admin/workspace.title') }} · {{ config('app.name') }}</title>

        @include('layouts.parts.meta')
        @include('layouts.parts.favicons')

        @vite([
            'resources/css/admin/main.css',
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
    <body class="admin-ui" data-admin-theme="light">
        <a class="admin-skip" href="#admin-main">{{ __('admin/workspace.skip') }}</a>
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
        @include('adminLayout::parts.jump')
        @include('adminLayout::parts.shortcuts')
        @livewireScripts
    </body>
</html>
