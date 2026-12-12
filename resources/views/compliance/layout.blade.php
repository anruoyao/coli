<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, sans-serif; background: #111; color: #f7f7f7; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: clamp(1rem, 4vw, 2rem); background: radial-gradient(circle at top, #292929, #111 65%); }
        main { width: min(100%, 36rem); padding: clamp(1.25rem, 4vw, 2rem); border: 1px solid #454545; border-radius: 1.25rem; background: #1b1b1b; }
        h1 { margin: 0 0 .75rem; font-size: 1.6rem; }
        p { color: #c6c6c6; line-height: 1.6; }
        form { display: grid; gap: 1rem; margin-top: 1.5rem; }
        label { display: grid; gap: .4rem; line-height: 1.5; }
        input, textarea { padding: .65rem; border: 1px solid #666; border-radius: .5rem; background: #141414; color: inherit; font: inherit; }
        .check { display: flex; gap: .65rem; align-items: flex-start; }
        .check input { margin-top: .35rem; accent-color: #d59bff; }
        .actions { display: flex; gap: .75rem; flex-wrap: wrap; }
        button, a { border-radius: .7rem; padding: .75rem 1rem; font: inherit; text-decoration: none; cursor: pointer; }
        button { border: 0; background: #d59bff; color: #18121f; font-weight: 700; }
        a { color: #eee; border: 1px solid #666; }
        [role=alert] { color: #ff9b9b; }
    </style>
</head>
<body>
    <main>@yield('content')</main>
</body>
</html>
