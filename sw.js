/**
 * Woodson Chapel PWA Service Worker
 * Offline-first precaching of all Study Game question packs, assets, and website pages.
 * Network-first strategy when online so deployed updates appear immediately,
 * with cache fallback (including ignoreSearch for ?v= cache-busted assets) when offline.
 * Never caches /study/api.php.
 */
const CACHE_NAME = 'woodson-pwa-v2026-12-22-17';
const PRECACHE_URLS = [
    '/',
    '/index.php',
    '/visit.php',
    '/visitors.php',
    '/greeters.php',
    '/classes.php',
    '/ministries.php',
    '/community.php',
    '/leadership.php',
    '/events.php',
    '/manifest.webmanifest',
    '/assets/css/woodson.css',
    '/assets/css/themes.css',
    '/assets/js/woodson.js',
    '/assets/js/chat-core.js',
    '/assets/js/site-auth-chat.js',
    '/assets/js/visitors.js',
    '/assets/js/pwa-install.js',
    '/assets/img/pwa-192.png',
    '/assets/img/pwa-512.png',
    '/assets/img/apple-touch-icon.png',
    '/assets/img/favicon-32.png',
    '/assets/img/favicon.ico',
    '/assets/img/logo-color.png',
    '/assets/img/logo-white.png',
    '/study/',
    '/study/study.css',
    '/study/study.js',
    '/study/study-data.js',
    '/study/study-extra-data.js',
    '/study/study-pillars-data.js',
    '/study/study-lesser-data.js',
    '/study/study-more-data.js',
    '/study/study-expert-data.js',
    '/study/study-library-pack.js',
    '/study/study-expanded-pack.js',
    '/study/study-hard-expert-pack.js',
    '/study/study-tiered-pack.js',
    '/study/study-sermon-data.js',
    '/study/packs/pack-ot-judges-prophets.js',
    '/study/packs/pack-jesus-miracles-covenants.js',
    '/study/packs/pack-church-paul-revelation.js',
    '/study/packs/pack-women-wisdom-geography.js',
    '/study/packs/pack-lesser-characters-verses.js',
    '/study/packs/pack-worship-pillars-books.js',
    '/study/packs/pack-2000-a.js',
    '/study/packs/pack-2000-b.js',
    '/study/packs/pack-2000-c.js'
];

async function warmCacheUrls(urls) {
    const cache = await caches.open(CACHE_NAME);
    const list = Array.isArray(urls) && urls.length ? urls : PRECACHE_URLS;
    await Promise.all(list.map(async (u) => {
        try {
            const req = new Request(u, { credentials: 'same-origin' });
            const existing = await cache.match(req, { ignoreSearch: true });
            if (existing) return;
            const res = await fetch(req);
            if (res && res.status === 200 && res.type === 'basic') {
                await cache.put(req, res.clone());
            }
        } catch (e) {}
    }));
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        warmCacheUrls(PRECACHE_URLS).then(() => self.skipWaiting())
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
            .catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                const exact = await cache.match(req);
                if (exact) return exact;
                const noQuery = await cache.match(req, { ignoreSearch: true });
                if (noQuery) return noQuery;
                if (req.mode === 'navigate') {
                    if (url.pathname.startsWith('/study')) {
                        const studyFallback = await cache.match('/study/', { ignoreSearch: true });
                        if (studyFallback) return studyFallback;
                    }
                    const homeFallback = await cache.match('/', { ignoreSearch: true });
                    if (homeFallback) return homeFallback;
                }
                return new Response('Offline', { status: 503, statusText: 'Offline' });
            })
    );
});

function classifyNotification(urlStr, explicitCategory, explicitPartnerId) {
    const u = String(urlStr || '/study/');
    let category = explicitCategory || '';
    let partnerId = (explicitPartnerId !== undefined && explicitPartnerId !== null) ? Number(explicitPartnerId) : null;

    if (!category) {
        const chatMatch = u.match(/[?&]chat=(-?\d+)/);
        if (u.indexOf('visitor=') !== -1) {
            category = 'visitor_card';
            partnerId = -1;
        } else if (u.indexOf('/greeters') !== -1 || u.indexOf('/visitors') !== -1) {
            category = 'greeters';
            partnerId = -1;
        } else if (chatMatch) {
            category = 'message';
            partnerId = Number(chatMatch[1]);
        } else if (u.indexOf('tab=mailbox') !== -1) {
            category = 'announcement';
            partnerId = 0;
        } else if (u.indexOf('/visit') !== -1) {
            category = 'service';
        } else {
            category = 'study';
        }
    }

    let tag = 'woodson-daily-study';
    if (category === 'visitor_card') {
        tag = 'woodson-vcard-' + Date.now();
    } else if (category === 'greeters') {
        tag = 'woodson-greeters-chat';
    } else if (category === 'message' && partnerId !== null && !isNaN(partnerId)) {
        tag = 'woodson-chat-' + partnerId;
    } else if (category === 'announcement') {
        tag = 'woodson-announcement';
    } else if (category === 'service') {
        tag = 'woodson-service-reminder';
    }
    return { category, partnerId, tag };
}

function shouldCloseNotification(n, opts) {
    const categories = Array.isArray(opts && opts.categories) ? opts.categories : null;
    const targetPartner = (opts && opts.partnerId !== undefined && opts.partnerId !== null) ? Number(opts.partnerId) : null;
    const d = (n && n.data && typeof n.data === 'object') ? n.data : {};
    const inferred = classifyNotification(d.url || '', d.category || '', d.partnerId);
    const cat = d.category || inferred.category;
    const pid = (d.partnerId !== undefined && d.partnerId !== null) ? Number(d.partnerId) : inferred.partnerId;

    if (categories && categories.indexOf(cat) === -1) {
        return false;
    }
    if (targetPartner !== null && (cat === 'message' || cat === 'announcement')) {
        if (pid === null || isNaN(pid)) return targetPartner === 0;
        return pid === targetPartner;
    }
    return true;
}

self.addEventListener('message', (event) => {
    const msg = event.data;
    if (!msg) return;
    if (msg.type === 'WARM_OFFLINE_CACHE') {
        event.waitUntil(warmCacheUrls(msg.urls || PRECACHE_URLS));
        return;
    }
    if (msg.type !== 'DISMISS_NOTIFICATIONS') return;
    event.waitUntil(
        self.registration.getNotifications().then((list) => {
            list.forEach((n) => {
                if (shouldCloseNotification(n, msg)) {
                    n.close();
                }
            });
        }).catch(() => {})
    );
});

self.addEventListener('sync', (event) => {
    if (event.tag === 'woodson-progress-sync') {
        event.waitUntil(
            clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
                windowClients.forEach((c) => {
                    try { c.postMessage({ type: 'TRIGGER_PROGRESS_SYNC' }); } catch (e) {}
                });
            }).catch(() => {})
        );
    }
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
    const targetUrl = data.url || '/study/?tab=mailbox';
    const meta = classifyNotification(targetUrl, data.category, data.partnerId);

    event.waitUntil((async () => {
        // Guard against ghost notifications when a guest/user session has expired or signed out
        const isChatOrProtected = (
            meta.category === 'message' ||
            meta.category === 'greeters' ||
            meta.category === 'visitor_card' ||
            data.isTemp === true
        );
        if (isChatOrProtected) {
            try {
                const meRes = await fetch('/study/api.php?action=me', {
                    credentials: 'same-origin',
                    cache: 'no-store'
                });
                if (meRes.ok) {
                    const meData = await meRes.json();
                    if (meData && meData.ok && meData.authenticated === false) {
                        // Session is no longer signed in — silently clean up orphaned subscription and suppress ghost notification
                        try {
                            const sub = await self.registration.pushManager.getSubscription();
                            if (sub) {
                                await fetch('/study/api.php?action=push_unsubscribe', {
                                    method: 'POST',
                                    credentials: 'same-origin',
                                    headers: { 'Content-Type': 'application/json' },
                                    body: JSON.stringify({ endpoint: sub.endpoint })
                                }).catch(() => {});
                                await sub.unsubscribe().catch(() => {});
                            }
                        } catch (_) {}
                        return;
                    }
                }
            } catch (_) {
                // If offline/unreachable, fall through so legitimate notifications aren't lost
            }
        }

        const windowClients = await clients.matchAll({ type: 'window', includeUncontrolled: true });
        // Immediately notify any open tabs so Greeter screens refresh in real time (0ms latency)
        windowClients.forEach((c) => {
            try {
                c.postMessage({ type: 'WOODSON_PUSH_EVENT', payload: data, category: meta.category });
            } catch (e) {}
        });

        const isUrgentVisitorCard = (meta.category === 'visitor_card' || data.urgent === true);
        const allowWhenOpen = (data.allowWhenOpen === true);
        if (!allowWhenOpen) {
            const isGreeterTarget = targetUrl.includes('/greeters') || targetUrl.includes('/visitors');
            const isMessagesTarget = targetUrl.includes('/messages.php');
            const isActivelyViewing = windowClients.some((c) => {
                const vis = (c.visibilityState === 'visible' || c.focused);
                if (!vis) return false;
                if (isUrgentVisitorCard) {
                    return c.url.includes('/greeters') || c.url.includes('/visitors');
                }
                if (isMessagesTarget) {
                    return c.url.includes('/messages.php');
                }
                return isGreeterTarget
                    ? ((c.url.includes('/greeters') || c.url.includes('/visitors')) && c.url.includes('#chat'))
                    : c.url.includes('/study');
            });
            if (isActivelyViewing) return;
        }

        return self.registration.showNotification(data.title, {
            body: data.body,
            icon: data.icon || '/assets/img/pwa-192.png',
            badge: data.badge || '/assets/img/logo-white.png',
            tag: data.tag || meta.tag,
            renotify: (isUrgentVisitorCard || meta.category === 'message' || meta.category === 'announcement' || meta.category === 'greeters'),
            requireInteraction: isUrgentVisitorCard,
            vibrate: isUrgentVisitorCard ? [200, 90, 200] : undefined,
            data: {
                url: targetUrl,
                category: meta.category,
                partnerId: meta.partnerId,
                visitorId: data.visitorId || null
            }
        });
    })());
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification && event.notification.data && event.notification.data.url) || '/messages.php';
    const wantVisitors = targetUrl.includes('/greeters') || targetUrl.includes('/visitors');
    const wantMessages = targetUrl.includes('/messages.php');
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                const match = wantVisitors
                    ? (client.url.includes('/greeters') || client.url.includes('/visitors'))
                    : (wantMessages ? client.url.includes('/messages.php') : client.url.includes('/study'));
                if (match && 'focus' in client) {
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
