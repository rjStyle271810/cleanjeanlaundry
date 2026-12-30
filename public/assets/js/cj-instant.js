(function () {
    'use strict';

    const metaVersion = document.querySelector('meta[name="cj-version"]');
    const currentVersion = metaVersion ? metaVersion.content : '1';
    const CACHE_PREFIX = 'cj-pages-v';
    const CACHE_NAME = CACHE_PREFIX + currentVersion;
    const inflight = new Map();
    const memoryCache = new Map();

    // Purge old page caches whenever admin updates content or clears cache
    if ('caches' in window) {
        caches.keys().then((keys) => {
            keys.forEach((key) => {
                if (key.startsWith(CACHE_PREFIX) && key !== CACHE_NAME) {
                    caches.delete(key);
                }
            });
        }).catch(() => {});
    }

    function isNavigableUrl(urlObj) {
        if (!urlObj || urlObj.origin !== window.location.origin) return false;
        if (urlObj.protocol !== 'http:' && urlObj.protocol !== 'https:') return false;
        if (urlObj.search) return false;

        const path = urlObj.pathname.toLowerCase();
        if (path.includes('/admin') || path.includes('/logout') || path.includes('/api/')) return false;
        if (/\.(?:pdf|zip|rar|png|jpe?g|webp|gif|svg|ico|mp4|webm|mp3|css|js|xml|txt)$/i.test(path)) return false;

        return true;
    }

    function normalizeKey(url) {
        const u = new URL(url, window.location.href);
        return u.origin + u.pathname;
    }

    async function getCachedHtml(url) {
        const key = normalizeKey(url);
        if (memoryCache.has(key)) {
            return memoryCache.get(key);
        }
        if ('caches' in window) {
            try {
                const cache = await caches.open(CACHE_NAME);
                const match = await cache.match(key);
                if (match) {
                    const html = await match.text();
                    memoryCache.set(key, html);
                    return html;
                }
            } catch {
            }
        }
        return null;
    }

    async function storeCachedHtml(url, html) {
        if (!html || typeof html !== 'string') return;
        const key = normalizeKey(url);
        memoryCache.set(key, html);
        if ('caches' in window) {
            try {
                const cache = await caches.open(CACHE_NAME);
                await cache.put(key, new Response(html, {
                    status: 200,
                    headers: { 'Content-Type': 'text/html; charset=UTF-8' },
                }));
            } catch {
            }
        }
    }

    async function fetchHtml(url) {
        const key = normalizeKey(url);
        if (inflight.has(key)) {
            return inflight.get(key);
        }

        const promise = fetch(key, {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'X-CJ-Instant': '1' },
        }).then(async (res) => {
            if (!res.ok) return null;
            const ct = res.headers.get('Content-Type') || '';
            if (!ct.includes('text/html')) return null;
            const html = await res.text();
            // Verify version hasn't changed on the server
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const remoteMeta = doc.querySelector('meta[name="cj-version"]');
            if (remoteMeta && remoteMeta.content && remoteMeta.content !== currentVersion) {
                return { versionMismatch: true, url: key };
            }
            await storeCachedHtml(key, html);
            return html;
        }).catch(() => null).finally(() => {
            inflight.delete(key);
        });

        inflight.set(key, promise);
        return promise;
    }

    // Store current initial page in Cache API right away
    window.addEventListener('load', () => {
        try {
            const currentKey = normalizeKey(window.location.href);
            if (isNavigableUrl(new URL(currentKey)) && !memoryCache.has(currentKey)) {
                storeCachedHtml(currentKey, '<!DOCTYPE html>\n' + document.documentElement.outerHTML);
            }
        } catch {
        }
    }, { once: true });

    function prefetchLink(anchor) {
        if (!anchor || anchor.target === '_blank' || anchor.hasAttribute('download')) return;
        const href = anchor.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return;

        let urlObj;
        try {
            urlObj = new URL(anchor.href, window.location.href);
        } catch {
            return;
        }
        if (!isNavigableUrl(urlObj)) return;
        if (normalizeKey(urlObj.href) === normalizeKey(window.location.href)) return;

        getCachedHtml(urlObj.href).then((cached) => {
            if (!cached) fetchHtml(urlObj.href);
        });
    }

    function swapPage(html, targetUrl, pushState = true) {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const newPage = doc.getElementById('page');
        const currentPage = document.getElementById('page');
        if (!newPage || !currentPage) {
            window.location.href = targetUrl;
            return;
        }

        // Update title & meta description
        if (doc.title) document.title = doc.title;
        const newDesc = doc.querySelector('meta[name="description"]');
        const curDesc = document.querySelector('meta[name="description"]');
        if (newDesc && curDesc) {
            curDesc.setAttribute('content', newDesc.getAttribute('content') || '');
        } else if (newDesc && !curDesc) {
            document.head.appendChild(newDesc.cloneNode(true));
        }

        // Update body class
        document.body.className = doc.body.className;

        // Close responsive mobile nav if open
        document.documentElement.classList.remove('responsive', 'popupFormOpen');

        // Swap #page content
        currentPage.replaceWith(newPage);

        // Update responsive nav clone if present
        const respNav = document.querySelector('.responsive_nav');
        const menuList = newPage.querySelector('.menu');
        if (respNav && menuList) {
            respNav.innerHTML = '<ul>' + menuList.innerHTML + '</ul>';
            respNav.querySelectorAll('.menu-item-has-children').forEach((li) => {
                const arrow = document.createElement('span');
                arrow.className = 'fa-solid fa-angle-down subarrow';
                li.appendChild(arrow);
            });
        }

        if (pushState) {
            window.history.pushState({ cjInstant: true }, '', targetUrl);
        }

        // Scroll to hash or top
        const urlObj = new URL(targetUrl, window.location.href);
        if (urlObj.hash) {
            const targetEl = document.querySelector(urlObj.hash);
            if (targetEl) {
                targetEl.scrollIntoView();
            } else {
                window.scrollTo(0, 0);
            }
        } else {
            window.scrollTo(0, 0);
        }

        // Re-initialize theme widgets & sticky sidebars
        if (typeof window.cjInitPageWidgets === 'function') {
            window.cjInitPageWidgets();
        }
        if (typeof window.cjInitStickySidebars === 'function') {
            window.cjInitStickySidebars();
        }
    }

    async function navigateTo(url, pushState = true) {
        let html = await getCachedHtml(url);
        if (!html) {
            html = await fetchHtml(url);
        }

        if (!html || (typeof html === 'object' && html.versionMismatch)) {
            window.location.href = url;
            return;
        }

        swapPage(html, url, pushState);
    }

    // Prefetch on hover / touch
    document.addEventListener('pointerenter', (e) => {
        const a = e.target.closest?.('a');
        if (a) prefetchLink(a);
    }, { capture: true, passive: true });

    document.addEventListener('touchstart', (e) => {
        const a = e.target.closest?.('a');
        if (a) prefetchLink(a);
    }, { capture: true, passive: true });

    // Intercept internal link clicks for instant tab-like navigation
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest?.('a');
        if (!a || a.target === '_blank' || a.hasAttribute('download')) return;

        const href = a.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:')) return;

        let urlObj;
        try {
            urlObj = new URL(a.href, window.location.href);
        } catch {
            return;
        }

        if (!isNavigableUrl(urlObj)) return;
        if (urlObj.pathname === window.location.pathname && urlObj.hash) return;

        e.preventDefault();
        navigateTo(urlObj.href, true);
    });

    // Handle Back / Forward buttons
    window.addEventListener('popstate', () => {
        const urlObj = new URL(window.location.href);
        if (isNavigableUrl(urlObj)) {
            navigateTo(urlObj.href, false);
        }
    });
})();
