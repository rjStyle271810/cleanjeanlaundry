# 02 — Admin Auth, RBAC & Security

## Brief Description
Covers admin authentication, custom login URL routing, strict 404 responses for wrong/unauthenticated admin URLs, role-based access control (`EnsureAdminAccess`), and Cloudflare Turnstile integration.

## Key Files
- `routes/web.php`
- `app/Http/Controllers/AuthController.php`
- `app/Http/Middleware/EnsureAdminAccess.php`
- `app/Http/Middleware/SecurityHeaders.php`
- `app/Http/Controllers/Admin/UserController.php`
- `app/Http/Controllers/Admin/ModuleManagementController.php`
- `app/Support/Turnstile.php`

## Implementation Rules
1. **Custom Admin Login URL (`admin_login_path`):**
   - Stored in `settings` (`admin_login_path`, default `manage`).
   - Cached in `Cache::store('file')` in `routes/web.php` keyed by `SiteCache::dataVersion()`.
   - Auth sub-routes (`register`, `forgot-password`, `verify-code`, `reset-password`, `logout`) strip trailing `/login` from `$adminLoginPath` to form `$adminAuthBase` (so `manage/login` -> `/manage/register`, `/manage/forgot-password`, etc.).
2. **404 Instead of Redirects on Invalid/Unauthenticated Admin Links:**
   - `EnsureAdminAccess` calls `abort(404)` when `!Auth::check()` (never redirects to `route('login')`).
   - Legacy `/login`, `/register`, `/forgot-password` redirects are removed; `/admin/login` returns `abort(404)` when `$adminLoginPath !== 'admin/login'`.
3. **Superadmin-Only & RBAC:**
   - `admin.modules.*`, `admin.acf.*`, `admin.users.*`, `admin.smtp.*`, `admin.settings.auth*`, `admin.cache.*`, and `admin_login_path` in General Settings are restricted to `$user->isSuperAdmin()`.
   - Module-level `read`, `write`, `delete`, `publish` permissions are enforced via `$user->canPerform($module, $action)`.
4. **Cloudflare Turnstile:**
   - `Turnstile::isEnabled()` automatically returns `false` on `APP_ENV=local` and local hosts (`localhost`, `127.0.0.1`, `::1`, `*.local`, `*.test`).
