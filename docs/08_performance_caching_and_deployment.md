# 08 — Performance, Caching & Deployment

## Brief Description
Full-page file caching with gzip compression, automatic model-event invalidation, Admin Clear Cache asset busting, Service Worker (`sw.js`), and Apache/Laravel production config.

## Key Files
- `app/Support/SiteCache.php`
- `app/Http/Middleware/FrontendPageCache.php` & `HandleRedirects.php`
- `app/Providers/AppServiceProvider.php`
- `routes/admin.php` (`admin.cache.clear`)
- `public/sw.js` & `public/.htaccess`
- `resources/views/theme/{head,foot,layout}.blade.php`

## Architecture & Rules
1. **File-Based Page Cache (`FrontendPageCache`):**
   - Stores rendered `200 OK` public HTML in `Cache::store('file')` keyed by `cj_page:{dataVersion}:{assetVersion}:{md5(fullUrl)}`.
   - Replaces cached CSRF token with current `csrf_token()` on every hit and compresses with `gzencode(..., 6)` when `Accept-Encoding: gzip` is present.
2. **Automatic Data Invalidation:**
   - `AppServiceProvider::boot()` attaches `saved`, `deleted`, `restored` listeners on all CMS/ACF/Setting/Menu/Media/Redirect models to call `SiteCache::bumpDataVersion()`.
   - `AppServiceProvider`, `HandleRedirects`, and `routes/web.php` cache their bootstrap queries in `Cache::store('file')` keyed by `SiteCache::dataVersion()`.
3. **Manual CSS/JS Cache Clear:**
   - CSS/JS URLs use `SiteCache::assetUrl($path)` (`?v={filemtime}.{assetVersion}`).
   - Admin **Clear Cache** (`admin.cache.clear`) runs `Artisan::call('optimize:clear')` + `SiteCache::clearAll()`, bumping both `dataVersion` and `assetVersion`.
4. **Service Worker & Prerender:**
   - `public/sw.js?dv={dataVersion}&av={assetVersion}` caches static assets (`cj-static-{av}`) Cache-First and public HTML (`cj-pages-{dv}-{av}`) Stale-While-Revalidate.
   - `layout.blade.php` uses Speculation Rules with `"eagerness": "conservative"` (pointerdown only, never `"moderate"`).
   - `.env` uses `SESSION_DRIVER=file` and `CACHE_STORE=file` to avoid remote MySQL latency on every request.
