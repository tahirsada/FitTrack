/**
 * service-worker.js — FitTrack PWA service worker
 * ------------------------------------------------
 * Caches the static app shell for offline use and faster loads.
 * API GET requests are network-first (so data stays fresh, with a cached
 * fallback when offline); POST/PUT/DELETE are never intercepted.
 *
 * Relative URLs below resolve against the SW's own location, so this works
 * regardless of which folder FitTrack is installed in.
 */
const CACHE = 'fittrack-v2';
const ASSETS = [
    './',
    './assets/css/style.css',
    './assets/js/app.js',
    './manifest.webmanifest',
    './assets/icons/icon-192.png',
    './assets/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE)
            .then((c) => c.addAll(ASSETS))
            .catch(() => {})          // a missing asset shouldn't block install
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;                 // never cache mutations

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;  // let CDNs go straight to network

    // API reads: network-first, fall back to cache when offline.
    if (url.pathname.includes('/api/')) {
        event.respondWith(fetch(req).catch(() => caches.match(req)));
        return;
    }

    // Pages & static assets: serve from cache fast, refresh in the background.
    event.respondWith(
        caches.match(req).then((cached) => {
            const network = fetch(req)
                .then((res) => {
                    if (res && res.status === 200 && res.type === 'basic') {
                        const copy = res.clone();
                        caches.open(CACHE).then((c) => c.put(req, copy));
                    }
                    return res;
                })
                .catch(() => cached);
            return cached || network;
        })
    );
});
