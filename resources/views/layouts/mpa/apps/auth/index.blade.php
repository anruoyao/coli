<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @hasSection('accountRedesign') data-theme="{{ theme_name() === 'light' ? 'light' : 'dark' }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name') }}</title>

        @include('layouts.parts.meta')
        @include('layouts.parts.favicons')

        @vite([
            config('assets.fonts.sans'),
            config('assets.fonts.mono')
        ])

        @hasSection('accountRedesign')
            @vite(['resources/css/spa/apps/desktop/auth.css', 'resources/js/mpa/account-pages.js'])
        @else
            @if(theme_name() == 'dark')
                <link rel="stylesheet" href="{{ asset('build/assets/desktop-auth-dark.css') }}?v={{ $buildNumber }}">
            @else
                @vite('resources/css/spa/apps/desktop/auth.css')
            @endif
        @endif

        @livewireStyles
        @stack('styles')

        @include('layouts.parts.head-code')
    </head>
    <body @hasSection('accountRedesign') class="account-page account-page-auth" data-account-page @else class="bg-bg-pr pt-14" style="min-width: 320px;" @endif>
    @hasSection('accountRedesign')
            @include('layouts.mpa.parts.header')
            <main class="account-auth-layout">
                <div class="account-story">
                    <a class="account-brand" href="{{ route('user.desktop.index') }}">
                        <img src="{{ $logotypeUrl }}" alt="" width="32" height="32">
                        <span>{{ config('app.name') }}</span>
                    </a>
                    <p class="account-story-title">{{ __('account_ui.story_title') }}</p>
                    <p class="account-story-copy">{{ __('account_ui.story_description') }}</p>
                    <div class="account-story-art" aria-hidden="true"></div>
                </div>
                <div class="account-auth-card account-glass">
                    <div class="account-card-material" data-account-card aria-hidden="true"></div>
                    <div class="account-card-content">@yield('pageContent')</div>
                </div>
            </main>
            @include('layouts.mpa.parts.footer')
    @else
            @include('layouts.mpa.parts.header')
            <div class="flex-col flex min-h-screen">
                <div class="flex justify-center py-12 md:py-24 px-4 flex-1">
                    <div class="auth-content">@yield('pageContent')</div>
                </div>
                @include('layouts.mpa.parts.footer')
            </div>
    @endif

    @stack('scripts')
    @livewireScripts
    @include('layouts.parts.footer-code')
    </body>
</html>
