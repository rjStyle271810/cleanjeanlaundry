const STATIC_PREFIX = 'cj-static-';
const PAGE_PREFIX = 'cj-pages-';
const PARAMS = new URL(self.location.href).searchParams;
const ASSET_VER = PARAMS.get('av') || PARAMS.get('v') || 'v1';
const DATA_VER = PARAMS.get('dv') || ASSET_VER;
const STATIC_CACHE = STATIC_PREFIX + ASSET_VER;
const PAGE_CACHE = PAGE_PREFIX + DATA_VER + '-' + ASSET_VER;

self.addEventListener('install', () => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => (key.startsWith(STATIC_PREFIX) && key !== STATIC_CACHE)
                        || (key.startsWith(PAGE_PREFIX) && key !== PAGE_CACHE))
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    if (url.pathname.includes('/admin') || url.pathname.includes('/forms/') || url.pathname.includes('/api/') || url.searchParams.has('s')) {
        return;
    }

    const isStaticAsset = /\.(?:css|js|webp|png|jpe?g|gif|svg|ico|woff2?|ttf|eot)$/i.test(url.pathname)
        || url.pathname.includes('/assets/')
        || url.pathname.includes('/uploads/');

    if (isStaticAsset) {
        event.respondWith(
            caches.open(STATIC_CACHE).then((cache) =>
                cache.match(req).then((cached) => {
                    if (cached) return cached;
                    return fetch(req).then((res) => {
                        if (res && res.status === 200) {
                            cache.put(req, res.clone());
                        }
                        return res;
                    });
                })
            )
        );
        return;
    }

    // Public HTML navigation: network-first so admin updates & redirects apply immediately, with cache fallback offline
    const accept = req.headers.get('accept') || '';
    if (req.mode === 'navigate' || accept.includes('text/html')) {
        event.respondWith(
            caches.open(PAGE_CACHE).then((cache) =>
                fetch(req).then((res) => {
                    if (res && res.redirected) {
                        cache.delete(req);
                    } else if (res && res.status === 200 && (res.headers.get('content-type') || '').includes('text/html')) {
                        cache.put(req, res.clone());
                    }
                    return res;
                }).catch(() => cache.match(req))
            )
        );
    }
});
