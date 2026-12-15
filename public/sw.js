const CACHE_VERSION = 'foodcourt-unesa-v2';
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
    OFFLINE_URL,
    '/manifest.webmanifest',
    '/images/pwa-192x192.png',
    '/images/pwa-512x512.png',
    '/images/unesa.webp',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_VERSION)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    // Jangan pernah cache API, OAuth, Sanctum, atau payload JSON Inertia agar CSRF & data selalu segar.
    if (
        url.pathname.startsWith('/api/') ||
        url.pathname.startsWith('/auth/') ||
        url.pathname.startsWith('/sanctum/') ||
        request.headers.get('X-Inertia') === 'true'
    ) {
        return;
    }

    // Navigasi halaman selalu lewat jaringan; tampilkan offline.html hanya jika koneksi terputus.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cachedOffline = await caches.match(OFFLINE_URL);
                return cachedOffline || Response.error();
            })
        );
        return;
    }

    // Aset hasil build Vite memiliki hash unik di nama file sehingga aman di-cache permanen.
    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_VERSION)
                            .then((cache) => cache.put(request, copy))
                            .catch(() => {});
                    }
                    return networkResponse;
                });
            })
        );
        return;
    }

    // Gambar statis/upload: tampilkan cache jika ada sambil memperbarui di latar belakang.
    if (url.pathname.startsWith('/images/') || url.pathname.startsWith('/storage/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const networkFetch = fetch(request)
                    .then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200) {
                            const copy = networkResponse.clone();
                            caches.open(CACHE_VERSION)
                                .then((cache) => cache.put(request, copy))
                                .catch(() => {});
                        }
                        return networkResponse;
                    })
                    .catch(() => cached || Response.error());

                return cached || networkFetch;
            })
        );
    }
});
