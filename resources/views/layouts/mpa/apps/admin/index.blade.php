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
            'resources/js/admin/main.js',
            'resources/js/mpa/rich.editor.js',
            config('assets.fonts.sans'),
            config('assets.fonts.mono')
        ])

        @if($adminTheme === 'dark')
            @vite('resources/css/mpa/rich.editor.css')
            <link rel="stylesheet" href="{{ asset('build/assets/admin-main-dark.css') }}?v={{ $buildNumber }}">
        @else
            @vite('resources/css/admin/main.css')
            @vite('resources/css/mpa/rich.editor.css')
        @endif

        @include('admin::operations.styles')
        @stack('styles')

        @stack('scripts')

        @livewireStyles
    </head>

    <body data-admin-theme="{{ $adminTheme }}" @class(['admin-ui', 'pt-20 pb-6', ($adminTheme === 'dark' ? 'bg-black' : 'bg-pr')])>
        <x-main>
            @include('adminLayout::parts.sidebar')

            @include('adminLayout::parts.header')

            <x-container>
                <x-messages.primary></x-messages.primary>
                @include('admin::operations.notices')
                <div class="app-min-vh">
                    @yield('pageContent')
                </div>

                <div class="fixed bg-bg-pr border-t border-bord-tr bottom-0 right-0 left-80 px-16 h-6 flex items-center">
                    <span class="block text-lab-sc text-cap-s">{{ __('admin/info.you_are_admin') }}</span>
                    <button type="button" id="admin-shortcuts-button" class="ml-auto text-lab-sc text-cap-s underline">Keyboard shortcuts</button>
                </div>
            </x-container>

            <x-modals.confirm.confirm></x-modals.confirm.confirm>


            @include('adminLayout::parts.shortcuts')
            @livewireScripts
        </x-main>
    </body>
</html>
