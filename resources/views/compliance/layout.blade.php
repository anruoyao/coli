<!DOCTYPE html>
<html data-theme="{{ theme_name() }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite('resources/css/document/main.css')
</head>
<body class="compliance-body">
    <main class="compliance-page">@yield('content')</main>
</body>
</html>
