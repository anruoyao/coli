@if (config('app.pwa_enabled'))
    <link rel="manifest" href="{{ asset('pwa/manifest.webmanifest') }}">
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('/pwa/service-worker.js').catch(() => {}));
        }
    </script>
@endif
