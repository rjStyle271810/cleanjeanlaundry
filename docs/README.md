# Clean Jean Laundry CMS — Technical Notes

## Caching & Performance
- **Server-Side Page Cache (`app/Http/Middleware/FrontendPageCache.php` & `app/Support/SiteCache.php`):**
  - Public `GET`/`HEAD` HTML pages are cached in `Cache::store('file')` with `gzencode` compression when supported by the client.
  - CSRF tokens are refreshed dynamically on cache hits.
  - `SiteCache::bumpDataVersion()` is triggered automatically via Eloquent model events in `AppServiceProvider` whenever CMS content or settings are saved/deleted/restored.
  - **Admin Clear Cache (`admin.cache.clear`):** Clears Laravel caches and calls `SiteCache::clearAll()`, bumping both `dataVersion` and `assetVersion` so updated CSS/JS files take effect immediately.
- **Service Worker (`public/sw.js`):**
  - Static assets (`/assets/*`, `/uploads/*`, CSS, JS, images, fonts) are cached Cache-First under `cj-static-{av}`.
  - Public HTML pages use Stale-While-Revalidate under `cj-pages-{dv}-{av}` so repeat visits open immediately while refreshing in the background.
  - `/admin`, `/forms/`, `/api/`, and `?s=` search queries are never cached.

## Security & Admin Routing
- **Admin Login URL (`admin_login_path`):** Visible and editable only by `superadmin` in General Settings (`resources/views/admin/settings/index.blade.php` & `SettingController`).
- **404 on Invalid/Unauthenticated Admin Links:** `EnsureAdminAccess` aborts with `404` when unauthenticated, and invalid/legacy login paths return `404` instead of redirecting (`routes/web.php`).
- **Cloudflare Turnstile (`app/Support/Turnstile.php`):** Automatically disabled in `local` environment and on local hosts (`localhost`, `127.0.0.1`, `::1`, `*.local`, `*.test`).

## Editor & Frontend Features
- **Classic Editor (`public/assets/admin/js/classic-editor.js`):** Supports nested inline formatting (`<strong>`) inside `<h1>`–`<h6>` headings via both toolbar buttons and keyboard shortcuts (`Ctrl/Cmd+B`, `I`, `U`, `K`).
- **Permalinks (`app/Support/ContentPermalink.php`):** Blog and Service edit permalinks respect `url_mode` (`slug_only`, `cat_post`, `cat_subcat_post`, `post_only`) and `base_slug`.
- **Sticky Layout (`public/assets/css/style.css`):** Homepage `.stickypart > .stickycontent` uses pure CSS `position: sticky; top: 0;`; inner pages (`blog`, `blog-single`, `service-single`) use `StickySidebar` JS via `[data-sticky-sidebar]`.
- **Home About Video (`app/Http/Controllers/CleanJeanController.php` & `public/assets/js/custom.js`):** Supports both uploaded `video_file` and `youtube`/`link` URLs (including Shorts and standard links) with poster preview and autoplay on click.
