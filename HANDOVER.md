# HANDOVER.md — Clean Jean Laundry Laravel CMS

**Last Updated:** 2026-12-31

## 1. Current Project Status
- **Admin Panel, Database Schema, ACF Engine, Options Pages, Settings & SEO, CPTs & Taxonomies, Caching, and Reusable Frontend Helpers** are **100% implemented and verified**.
- All step-by-step technical prompts are documented in `docs/01_*.md` through `docs/09_*.md`, and tracked in `AGENTS.md` (`[x]` = done, `[ ]` = next).

## 2. Key Changes Completed in This Handover
1. **Cloudflare Turnstile (`app/Support/Turnstile.php`):** Disabled automatically in `local` environment and on local hosts (`localhost`, `127.0.0.1`, `::1`, `*.local`, `*.test`) to prevent DevTools `debugger` loops and domain-mismatch console errors.
2. **Admin Login URL & 404 Security (`routes/web.php`, `EnsureAdminAccess.php`, `SettingController.php`, `admin/settings/index.blade.php`):**
   - `admin_login_path` is visible and editable **only** by `superadmin`.
   - Wrong/unauthenticated admin or login URLs return `404` instead of redirecting.
   - Auth sub-routes (`register`, `forgot-password`, `verify-code`, `reset-password`, `logout`) strip trailing `/login` from `admin_login_path`.
3. **Classic Editor (`public/assets/admin/js/classic-editor.js`, `public/assets/admin/css/admin.css`):**
   - Nested `<strong>` inside `<h1>`–`<h6>` works via both the **B** toolbar button and `Ctrl/Cmd+B/I/U/K` shortcuts.
4. **Permalinks (`app/Support/ContentPermalink.php`, `section-posts/edit.blade.php`, `cms-content-editor.blade.php`):**
   - Added `blogPrefix()` and `servicePrefix()` so edit-page permalinks respect `url_mode` (including `slug_only` / Post Name Root).
5. **Sticky Behavior (`public/assets/css/style.css`):**
   - Homepage `.stickypart > .stickycontent` uses pure CSS `position: sticky; top: 0;` (`html { overflow-x: clip; }`); inner pages (`blog`, `blog-single`, `service-single`) use `StickySidebar` JS via `[data-sticky-sidebar]`.
6. **Home About Video (`app/Http/Controllers/CleanJeanController.php`, `public/assets/js/custom.js`):**
   - Supports `video_type` = `youtube`/`link` (Shorts & standard URLs) with poster + play icon + autoplay `<iframe>` on click, as well as `file`.
7. **CPT & Taxonomy Admin UI (`admin/cpt/index.blade.php`, `admin/cpt/taxonomy.blade.php`, `blog/categories.blade.php`, `services/categories.blade.php`):**
   - Unified CPT list and taxonomy UIs with built-in post types/categories; removed "5 Suggested Categories" cards.
8. **Speed, Caching & Service Worker (`SiteCache.php`, `FrontendPageCache.php`, `AppServiceProvider.php`, `HandleRedirects.php`, `routes/web.php`, `routes/admin.php`, `public/sw.js`, `public/.htaccess`, `.env`):**
   - File-backed page cache (`7ms` cached vs `6246ms` uncached) with `gzencode` compression, dynamic CSRF replacement, Eloquent auto-invalidation, Admin Clear Cache (`dv` + `av` busting), `sw.js` static + HTML caching, Speculation Rules (`conservative`), and `SESSION_DRIVER=file` / `CACHE_STORE=file`.
9. **ACF Location Rules, Create Screens & AJAX Template Switching (`AcfFieldGroup.php`, `PageController.php`, `ServiceController.php`, `cms-content-editor.blade.php`, `classic-editor.js`, `routes/admin.php`):**
   - `PageController::create()` and `ServiceController::create()` now evaluate `AcfFieldGroup::matchesEntity()` (`template` defaults to `'default'` on pages) so `Default Page`, `Inner Banner`, and `Service Details` appear on "Add New" screens.
   - `cj_inner_banner` location rules now include `services`, `blog`, and `areas` in addition to `pages`.
   - Changing the **Page Template** dropdown on Page Create/Edit dynamically reloads `#page-acf-metaboxes` via AJAX (`admin.pages.acf-metaboxes`), hiding `Default Page` fields when another template is selected and re-initializing `.classic-editor`.

## 3. Environment & Deployment Notes
- `.env` currently points `DB_HOST` to `192.168.2.244` (`DB_DATABASE=cleanjeanlaundry_laravel`) with `APP_ENV=production`, `SESSION_DRIVER=file`, `CACHE_STORE=file`.
- After deploying code to a server, run:
  ```bash
  php artisan optimize:clear
  ```
- When building new frontend themes, follow `docs/07_reusable_frontend_integration.md` and check `AGENTS.md` for `[ ]` items only.
