# Project Master Prompt — Clean Jean Laundry Laravel CMS

Use this prompt when starting a new session or onboarding an AI coding assistant to this repository (`cleanjeanlaundry_laravel`).

---

## Context & Architecture
- **Framework:** Laravel (PHP 8.x) + Blade templates + Bootstrap 5 + jQuery (`public/assets/js/custom.js`).
- **Frontend Theme:** `resources/views/theme/` (`layout.blade.php`, `head.blade.php`, `foot.blade.php`, `pages/*`, `components/*`), routed primarily through `app/Http/Controllers/CleanJeanController.php` and `app/Http/Controllers/FrontendController.php`.
- **Admin Panel:** `resources/views/admin/` & `resources/views/layouts/admin.blade.php`, routed via `routes/admin.php` and protected by `app/Http/Middleware/EnsureAdminAccess.php`.
- **Permalinks & Custom Fields:** Managed by `app/Support/ContentPermalink.php`, `AcfPostType`, `AcfFieldGroup`, `AcfField`, and `AcfFieldValue`.

## Core Rules & Conventions (Do Not Break)
1. **Caching & Performance:**
   - Public `GET`/`HEAD` HTML responses are cached on disk via `App\Http\Middleware\FrontendPageCache` and `App\Support\SiteCache` (`Cache::store('file')`) with gzip compression (`gzencode`) and dynamic CSRF token replacement.
   - `AppServiceProvider` automatically calls `SiteCache::bumpDataVersion()` on model `saved`/`deleted`/`restored` events so admin content updates appear immediately.
   - Static CSS/JS URLs use `SiteCache::assetUrl(...)` (`filemtime` + `assetVersion`). Clicking **Clear Cache** in Admin (`admin.cache.clear`) calls `SiteCache::clearAll()`, bumping both `dataVersion` and `assetVersion`.
   - `public/sw.js` caches static assets (`cj-static-{av}`) and public HTML (`cj-pages-{dv}-{av}`) while excluding `/admin`, `/forms/`, `/api/`, and `?s=`.
   - `layout.blade.php` uses Speculation Rules with `"eagerness": "conservative"` (never `"moderate"` to avoid flooding on hover).
   - Keep `SESSION_DRIVER=file` and `CACHE_STORE=file` in `.env` when using a remote MySQL host.
2. **Admin Security & Routing:**
   - **Admin Login URL (`admin_login_path`):** Visible and editable only by `superadmin` (`resources/views/admin/settings/index.blade.php`, `SettingController`).
   - **No Redirects on Invalid Admin/Login Links:** `EnsureAdminAccess` aborts with `404` when unauthenticated, and invalid/legacy login routes (`/login`, `/admin/login` when customized) return `404` in `routes/web.php`.
   - Auth sub-routes (`register`, `forgot-password`, `verify-code`, `reset-password`, `logout`) strip trailing `/login` from `admin_login_path` to form `$adminAuthBase`.
3. **Cloudflare Turnstile (`app/Support/Turnstile.php`):**
   - Automatically disabled in `local` environment and on local hosts (`localhost`, `127.0.0.1`, `::1`, `*.local`, `*.test`) to avoid DevTools `debugger` pauses and domain-mismatch console errors.
4. **Classic Editor (`public/assets/admin/js/classic-editor.js` & `public/assets/admin/css/admin.css`):**
   - Supports bolding (`<strong>`) inside `<h1>`–`<h6>` headings via both the toolbar **B** button and keyboard shortcuts (`Ctrl/Cmd+B`, `I`, `U`, `K`).
5. **Sticky Behavior (`public/assets/css/style.css`):**
   - Homepage `.stickypart > .stickycontent` (`homeabout`, `faq`) uses pure CSS `position: sticky; top: 0;` with `html { overflow-x: clip; }`.
   - Inner pages (`blog`, `blog-single`, `service-single`) use `StickySidebar` JS via `[data-sticky-sidebar]` and `[data-sticky-container]`.
6. **Home About Video (`CleanJeanController.php` & `public/assets/js/custom.js`):**
   - Respects `video_type` (`youtube`/`link` vs `file`). YouTube links (Shorts, `watch?v=`, `youtu.be/`, `embed/`, `live/`) render a poster + `.playIcon` placeholder and load the autoplay `<iframe>` on click.
7. **ACF Location Rules & AJAX Page Template Switching (`AcfFieldGroup.php`, `PageController.php`, `ServiceController.php`, `cms-content-editor.blade.php`):**
   - `PageController::create()` and `ServiceController::create()` evaluate `matchesEntity()` (blank/new page `template` defaults to `'default'`).
   - `cj_inner_banner` matches `pages` (except `home` & `wedding-dress-cleaning`), `services`, `blog`, and `areas`.
   - Changing `select#template` on Page Create/Edit fetches `route('admin.pages.acf-metaboxes')` via AJAX, replacing `#page-acf-metaboxes` (hiding `Default Page` fields when non-default templates are chosen) and calling `window.initClassicEditors()`.

## Verification Checklist After Changes
- Run `php -l` on any modified PHP files and `node --check` on any modified JS files.
- Run `php artisan optimize:clear` (or `view:clear` / `route:clear`) after deployment or route/view changes.
