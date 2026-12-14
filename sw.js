/**
 * Woodson Chapel PWA Service Worker
 * Network-first strategy so deployed updates always appear immediately,
 * with cache fallback for offline resilience. Never caches /study/api.php.
 */
const CACHE_NAME = 'woodson-pwa-v2026-12-14-10';
const PRECACHE_URLS = [
    '/',
    '/study/',
    '/manifest.webmanifest',
    '/assets/img/pwa-192.png',
    '/assets/img/pwa-512.png',
    '/assets/img/apple-touch-icon.png',
    '/assets/img/favicon-32.png'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (url.pathname.includes('api.php')) return;

    event.respondWith(
        fetch(req)
            .then((res) => {
                if (res && res.status === 200 && res.type === 'basic') {
                    const copy = res.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
                }
                return res;
            })
            .catch(() => caches.match(req).then((cached) => cached || caches.match('/')))
    );
});

self.addEventListener('push', (event) => {
    let data = { title: 'Woodson Chapel', body: 'New update from Woodson Chapel.', url: '/study/' };
    try {
        if (event.data) {
            const parsed = event.data.json();
            if (parsed && typeof parsed === 'object') {
                data = Object.assign(data, parsed);
            }
        }
    } catch (e) {
        if (event.data) data.body = event.data.text();
    }
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            // Do not show a push banner if the user is already actively viewing /study
            const isViewingStudy = windowClients.some(
                (c) => c.url.includes('/study') && (c.visibilityState === 'visible' || c.focused)
            );
            if (isViewingStudy) return;
            return self.registration.showNotification(data.title, {
                body: data.body,
                icon: data.icon || '/assets/img/pwa-192.png',
                badge: data.badge || '/assets/img/logo-white.png',
                data: { url: data.url || '/study/?tab=mailbox' }
            });
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification && event.notification.data && event.notification.data.url) || '/study/?tab=mailbox';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                if (client.url.includes('/study') && 'focus' in client) {
                    if ('navigate' in client) client.navigate(targetUrl);
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
