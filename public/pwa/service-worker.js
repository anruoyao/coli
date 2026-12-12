const BUILD_VERSION = '2026-12-12';
const CACHE_NAME = `colibri-static-${BUILD_VERSION}`;
const OFFLINE_URL = '/pwa/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll([
        OFFLINE_URL,
        '/pwa/manifest.webmanifest',
        '/pwa/icons/192x192.png',
        '/pwa/icons/512x512.png',
    ])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys
        .filter((key) => key.startsWith('colibri-static-') && key !== CACHE_NAME)
        .map((key) => caches.delete(key)))).then(() => self.clients.claim()));
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET' || new URL(request.url).origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).then((response) => {
            if (response.ok && new URL(request.url).pathname === '/') {
                const copy = response.clone();
                caches.open(CACHE_NAME).then((cache) => cache.put('/', copy));
            }
            return response;
        }).catch(async () => (await caches.match(request)) || (await caches.match('/')) || caches.match(OFFLINE_URL)));
        return;
    }

    if (/^\/(?:build|assets|pwa)\//.test(new URL(request.url).pathname)
        && /\.(?:js|css|png|jpe?g|gif|svg|webp|ico|woff2?|eot|ttf|otf|webmanifest)$/.test(new URL(request.url).pathname)) {
        event.respondWith(caches.open(CACHE_NAME).then(async (cache) => {
            const cached = await cache.match(request);
            const refresh = fetch(request).then((response) => {
                if (response.ok && response.type === 'basic') cache.put(request, response.clone());
                return response;
            }).catch(() => cached || new Response('', { status: 503 }));
            return cached || refresh;
        }));
    }
});

self.addEventListener('push', (event) => {
    let payload = {};
    try { payload = event.data ? event.data.json() : {}; } catch {}
    event.waitUntil(self.registration.showNotification(payload.title || 'Colibri', {
        body: payload.body || '',
        icon: '/pwa/icons/192x192.png',
        badge: '/pwa/icons/192x192.png',
        data: { url: payload.url || '/' },
    }));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const destination = new URL(event.notification.data?.url || '/', self.location.origin).href;
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
        const existing = clients.find((client) => client.url.startsWith(self.location.origin));
        if (existing) return existing.navigate(destination).then(() => existing.focus());
        return self.clients.openWindow(destination);
    }));
});
