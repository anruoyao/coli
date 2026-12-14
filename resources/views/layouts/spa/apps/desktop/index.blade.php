<!DOCTYPE html>
<html data-theme="light" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#f7f7f8">
        <meta name="color-scheme" content="light">
        <script>window.__COLIBRI_LIGHT_THEME__ = true;</script>
        @include('layouts.spa.apps.parts.theme')

        <title>{{ config('app.name') }}</title>

        @include('layouts.parts.meta')
        @include('layouts.parts.favicons')

        @vite([
            'resources/js/spa/apps/desktop/bootstrap/application.js',
            config('assets.fonts.sans'),
            config('assets.fonts.mono')
        ])

        @vite('resources/css/spa/apps/desktop/main.css')

        @include('layouts.spa.apps.parts.pwa')

        @include('layouts.parts.head-code')
    </head>
    <body class="font-sans antialiased bg-bg-pr min-w-0">
        @if(! empty($showDeviceSwitcher))
            <x-device-switcher.desktop></x-device-switcher.desktop>
        @endif

        @yield('pageContent')

        @include('layouts.spa.apps.parts.embeds')

        @include('layouts.parts.footer-code')
    </body>
</html>
