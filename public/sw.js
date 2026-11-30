/*
 * KataFit Service Worker
 * - Build-Assets (CSS/JS/Fonts) & Icons: Cache-first
 * - Seiten (Heute, Dojo, Training): Network-first mit Offline-Fallback aus dem Cache
 * - Übungsvideos (/exercise-media/): Cache-first inkl. Range-Requests (Training ohne Netz)
 * - POST-Requests werden nie gecacht
 */
const VERSION = 'katafit-v3';
const STATIC_CACHE = `${VERSION}-static`;
const PAGE_CACHE = `${VERSION}-pages`;
const MEDIA_CACHE = 'katafit-media'; // versionsunabhängig: Clips bleiben bei App-Updates erhalten
const OFFLINE_URL = '/offline';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) =>
            cache.addAll([OFFLINE_URL, '/manifest.webmanifest', '/app-icons/katafit.svg?v=2', '/app-icons/katafit-192.png?v=2']),
        ),
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION) && k !== MEDIA_CACHE).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Statische Build-Assets: Cache-first
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/app-icons/')) {
        event.respondWith(
            caches.match(request).then(
                (cached) =>
                    cached ||
                    fetch(request).then((response) => {
                        const copy = response.clone();
                        caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
                        return response;
                    }),
            ),
        );
        return;
    }

    // Übungsvideos: aus dem Cache (vom Player vorgeladen), Range-Anfragen werden aus dem Blob bedient
    if (url.pathname.startsWith('/exercise-media/')) {
        event.respondWith(serveMedia(request));
        return;
    }

    // Seiten: Network-first, Offline-Fallback
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const cacheable = ['/heute', '/dojo'].includes(url.pathname) || /^\/training\/\d+$/.test(url.pathname);
                    if (response.ok && cacheable) {
                        const copy = response.clone();
                        caches.open(PAGE_CACHE).then((cache) => cache.put(request, copy));
                    }
                    return response;
                })
                .catch(() => caches.match(request).then((cached) => cached || caches.match(OFFLINE_URL))),
        );
    }
});

async function serveMedia(request) {
    const cache = await caches.open(MEDIA_CACHE);
    const cached = await cache.match(request, { ignoreSearch: false });
    const range = request.headers.get('range');

    if (!cached) {
        const response = await fetch(request);
        if (response.status === 200 && !range) {
            cache.put(request, response.clone());
        }
        return response;
    }

    if (!range) return cached;

    // „bytes=start-end“ aus dem gecachten Gesamt-Clip ausschneiden (206 Partial Content)
    const blob = await cached.blob();
    const match = /bytes=(\d*)-(\d*)/.exec(range);
    const start = match && match[1] ? Number(match[1]) : 0;
    const end = match && match[2] ? Math.min(Number(match[2]), blob.size - 1) : blob.size - 1;

    return new Response(blob.slice(start, end + 1), {
        status: 206,
        statusText: 'Partial Content',
        headers: {
            'Content-Type': cached.headers.get('Content-Type') || 'video/mp4',
            'Content-Range': `bytes ${start}-${end}/${blob.size}`,
            'Content-Length': String(end - start + 1),
            'Accept-Ranges': 'bytes',
        },
    });
}
