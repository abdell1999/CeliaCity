'use strict';

const CACHE_NAME = 'celiacity-shell-v1';
const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.webmanifest',
    '/theme-init.js',
    '/icons/celiacity-icon.svg',
];

const EXCLUDED_PREFIXES = [
    '/admin',
    '/superadmin',
    '/login',
    '/register',
    '/logout',
    '/perfil',
    '/api/',
];

function isExcludedPath(pathname) {
    if (pathname.includes('/admin')) {
        return true;
    }
    return EXCLUDED_PREFIXES.some((prefix) => pathname.startsWith(prefix));
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Strictly ignore cross-origin requests (e.g. OpenStreetMap tiles gated by GDPR consent).
    if (url.origin !== self.location.origin) {
        return;
    }

    if (isExcludedPath(url.pathname)) {
        return;
    }

    // Cache-first only for fingerprinted Vite build assets & static shell files.
    if (url.pathname.startsWith('/build/assets/') || url.pathname.startsWith('/icons/')) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ||
                    fetch(request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                        }
                        return response;
                    }),
            ),
        );
        return;
    }

    // Network-first for HTML navigations so CSRF/auth/content never go stale; fallback offline.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html')),
        );
    }
});
