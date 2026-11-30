const CACHE_NAME = 'financeku-static-v1';
const OFFLINE_URL = '/offline.html';

const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '/manifest.json',
    '/icons/icon-192x192.png',
    '/icons/icon-512x512.png',
    '/icons/apple-touch-icon-180x180.png',
];

const STATIC_EXTENSIONS = /\.(?:css|js|png|jpg|jpeg|svg|webp|woff|woff2|ico)$/i;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_NAME)
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Never intercept non-GET requests (POST, PUT, PATCH, DELETE) to keep Laravel CSRF & forms intact.
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Only handle same-origin HTTP(S) requests.
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never intercept report export endpoints (PDF/Excel/CSV downloads).
    if (url.pathname.startsWith('/reports/export')) {
        return;
    }

    // Cache-First strategy for static build assets, icons, manifest, and fonts.
    const isStaticAsset =
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/icons/') ||
        url.pathname === '/manifest.json' ||
        url.pathname === '/favicon.ico' ||
        STATIC_EXTENSIONS.test(url.pathname);

    if (isStaticAsset) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }

                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.ok && networkResponse.type === 'basic') {
                        const responseClone = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, responseClone));
                    }

                    return networkResponse;
                });
            }),
        );

        return;
    }

    // Network-First strategy for HTML page navigations; fallback to offline.html only when offline.
    const acceptsHtml = request.headers.get('accept')?.includes('text/html') ?? false;

    if (request.mode === 'navigate' || acceptsHtml) {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL)),
        );
    }
});
