const CACHE_NAME = 'reloop-shell-v1';
const APP_ROOT = new URL('./', self.registration.scope);
const SHELL_ASSETS = [
    new URL('manifest.webmanifest', self.registration.scope).toString(),
    new URL('icons/reloop.svg', self.registration.scope).toString(),
    new URL('icons/reloop-192.png', self.registration.scope).toString(),
    new URL('icons/reloop-512.png', self.registration.scope).toString(),
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(SHELL_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((cacheNames) => Promise.all(
                cacheNames
                    .filter((cacheName) => cacheName.startsWith('reloop-shell-') && cacheName !== CACHE_NAME)
                    .map((cacheName) => caches.delete(cacheName)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const requestUrl = new URL(event.request.url);

    if (event.request.method !== 'GET' || requestUrl.origin !== self.location.origin) {
        return;
    }

    const staticAssetPath = new URL('build/assets/', self.registration.scope).pathname;
    const iconPath = new URL('icons/', self.registration.scope).pathname;
    const isAppAsset = requestUrl.pathname.startsWith(staticAssetPath)
        || requestUrl.pathname.startsWith(iconPath)
        || requestUrl.pathname === new URL('manifest.webmanifest', self.registration.scope).pathname;

    if (isAppAsset) {
        event.respondWith(
            caches.match(event.request)
                .then((cachedAsset) => cachedAsset || fetch(event.request).then((response) => {
                    if (!response.ok) {
                        return response;
                    }

                    return caches.open(CACHE_NAME)
                        .then((cache) => cache.put(event.request, response.clone()))
                        .then(() => response);
                })),
        );

        return;
    }

    if (event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response.ok && requestUrl.pathname === APP_ROOT.pathname) {
                    return caches.open(CACHE_NAME)
                        .then((cache) => cache.put(APP_ROOT.toString(), response.clone()))
                        .then(() => response);
                }

                return response;
            })
            .catch(async () => {
                const cachedPage = await caches.match(APP_ROOT.toString());

                if (cachedPage) {
                    return cachedPage;
                }

                return new Response(
                    '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Reloop offline</title><body style="font-family:system-ui;padding:2rem;color:#243756"><h1>Kamu sedang offline</h1><p>Hubungkan perangkat ke internet lalu coba lagi.</p></body></html>',
                    {
                        status: 503,
                        headers: { 'Content-Type': 'text/html; charset=utf-8' },
                    },
                );
            }),
    );
});
