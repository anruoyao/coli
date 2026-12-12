<!DOCTYPE html>
<html data-theme="{{ theme_name() === 'light' ? 'light' : 'dark' }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @include('layouts.parts.favicons')
    @vite('resources/js/mpa/account-pages.js')
</head>
<body class="account-page @yield('bodyClass')" data-account-page>
    <main class="account-compliance">@yield('content')</main>
</body>
</html>
