/*
 * OpenHIMS2 — Ortho Register service worker.
 *
 * Strategy:
 *   - Static assets (vendor CSS/JS, fonts, icons): cache-first, so the shell
 *     paints instantly and survives an outage.
 *   - Navigations (HTML pages): network-first, falling back to the last-cached
 *     copy of that page and, failing that, to offline.html. Never cache POST/
 *     PATCH/DELETE — those are writes that must reach the server.
 *
 * Bump CACHE_VERSION to force clients onto a new asset set.
 */
const CACHE_VERSION = 'ortho-v1';
const STATIC_CACHE  = `${CACHE_VERSION}-static`;
const PAGE_CACHE    = `${CACHE_VERSION}-pages`;

const PRECACHE = [
    '/offline.html',
    '/vendor/bootstrap/css/bootstrap.min.css',
    '/vendor/bootstrap/js/bootstrap.bundle.min.js',
    '/vendor/bootstrap-icons/bootstrap-icons.css',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            // addAll rejects if any single request 404s; add individually so one
            // missing asset can't abort the whole install.
            .then((cache) => Promise.all(
                PRECACHE.map((url) => cache.add(url).catch(() => null))
            ))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => !k.startsWith(CACHE_VERSION)).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    return url.pathname.startsWith('/vendor/') || url.pathname.startsWith('/icons/');
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Only GET is cacheable; writes and cross-origin calls pass straight through.
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(request).then((cached) =>
                cached || fetch(request).then((resp) => {
                    const copy = resp.clone();
                    caches.open(STATIC_CACHE).then((c) => c.put(request, copy));
                    return resp;
                })
            )
        );
        return;
    }

    // Page navigations: network-first with an offline fallback.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((resp) => {
                    const copy = resp.clone();
                    caches.open(PAGE_CACHE).then((c) => c.put(request, copy));
                    return resp;
                })
                .catch(() =>
                    caches.match(request).then((cached) => cached || caches.match('/offline.html'))
                )
        );
    }
});
