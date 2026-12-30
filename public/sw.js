const CACHE_NAME = 'jurnalguru-static-v1.4.2';
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
    OFFLINE_URL,
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/logo-smpn2-lemahabang.png',
];

const EXCLUDED_PREFIXES = [
    '/sso',
    '/login',
    '/logout',
    '/admin/backup',
    '/livewire',
];

const EXCLUDED_SEGMENTS = [
    '/export',
    '/download',
    '/cetak',
    '/template',
    '/pdf',
    '/excel',
];

const STATIC_ASSET_EXACT = new Set([
    OFFLINE_URL,
    '/logo-smpn2-lemahabang.png',
    '/favicon.svg',
    '/favicon-32x32.png',
    '/favicon-16x16.png',
    '/apple-touch-icon.png',
    '/favicon.ico',
]);

function isStudentPortalPath(pathname) {
    return pathname === '/nilai-murid' || pathname.startsWith('/nilai-murid/');
}

function isSensitiveOrDynamicPath(pathname) {
    if (EXCLUDED_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(`${prefix}/`))) {
        return true;
    }

    return EXCLUDED_SEGMENTS.some((segment) => pathname.includes(segment));
}

function isStaticAssetPath(pathname) {
    return (
        STATIC_ASSET_EXACT.has(pathname) ||
        pathname.startsWith('/build/assets/') ||
        pathname.startsWith('/icons/')
    );
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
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
                        .filter((key) => key.startsWith('jurnalguru-') && key !== CACHE_NAME)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Hanya proses request GET origin yang sama
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    const { pathname } = url;

    // Portal Nilai Mandiri Murid selalu ditangani langsung oleh browser (tanpa SW/cache)
    if (isStudentPortalPath(pathname)) {
        return;
    }

    // Path sensitif / dinamis: selalu network-only, jangan pernah disimpan ke cache
    if (isSensitiveOrDynamicPath(pathname)) {
        if (request.mode === 'navigate') {
            event.respondWith(
                fetch(request).catch(() => caches.match(OFFLINE_URL))
            );
        }
        return;
    }

    // Aset statis: stale-while-revalidate (cepat & hemat kuota)
    if (isStaticAssetPath(pathname)) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(request).then((cachedResponse) => {
                    const networkFetch = fetch(request)
                        .then((networkResponse) => {
                            if (
                                networkResponse &&
                                networkResponse.ok &&
                                networkResponse.type === 'basic'
                            ) {
                                cache.put(request, networkResponse.clone());
                            }
                            return networkResponse;
                        })
                        .catch(() => cachedResponse);

                    return cachedResponse || networkFetch;
                })
            )
        );
        return;
    }

    // Navigasi halaman HTML terautentikasi / umum: network-only, fallback ke offline.html
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
    }
});
