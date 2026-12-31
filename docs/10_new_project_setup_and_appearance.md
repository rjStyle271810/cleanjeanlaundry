# 10 — Admin Appearance & New Project Setup Guide

## Brief Description
Covers Admin Appearance themes, Users & Roles / Website Modules, and the exact step-by-step process to clone this CMS into a brand-new Laravel project with a fresh database and zero setup issues.

## Key Files
- `config/admin-themes.php`
- `app/Http/Controllers/Admin/{UserController,ProfileController,ModuleManagementController}.php`
- `database/migrations/*` & `database/seeders/{DatabaseSeeder,FreshUsersSeeder,CleanJeanSeeder}.php`
- `app/Support/BuiltinAcfPostTypeSeeder.php`

## Admin Appearance & System Modules
- **Appearance (`config/admin-themes.php`):** Per-user theme stored on `users.admin_theme` & `users.display_mode` (Light/Dark), supporting `Gradient` (12 presets), `Solid` (12 presets), brand presets, and `Use custom colors` (Page background, Card background, Accent, Text).
- **Users & Roles + Website Modules:** `UserController` manages Superadmin/Admin/Editor/Author roles and per-module `module_permissions`; `ModuleManagementController` toggles built-in and CPT modules (`module_enabled_*`, `module_reorder_*`).

## Step-by-Step: Creating a New Project from This CMS
1. **Copy & Install Dependencies:**
   - Copy the repository to the new project directory and run `composer install`.
2. **Configure `.env`:**
   - Copy `.env.example` to `.env`, set `APP_NAME`, `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, and keep `SESSION_DRIVER=file`, `CACHE_STORE=file`.
   - Generate app key: `php artisan key:generate`.
3. **Create Fresh Database & Run Migrations:**
   - Create an empty MySQL database matching `DB_DATABASE`.
   - Run `php artisan migrate` (creates all core CMS, ACF, Options, CPT, Taxonomy, SEO, Menu, Media, Redirect, Inquiry, and User tables).
4. **Seed Initial Superadmin & Built-in Post Types:**
   - For a clean project without Clean Jean sample content: run `php artisan db:seed --class=FreshUsersSeeder` (or create a `superadmin` user) and visit Admin to auto-seed built-in post types (`BuiltinAcfPostTypeSeeder`).
   - For full starter demo content: run `php artisan db:seed`.
5. **Swap Frontend Views Only:**
   - Keep `app/`, `routes/admin.php`, `resources/views/admin/`, and `database/migrations/` intact.
   - Replace/update frontend views in `resources/views/theme/` following `docs/07_reusable_frontend_integration.md` (dynamic logo, menus, `LinkField::format()`, `get_field()`, `option_field()`, `ContentPermalink`).
6. **Configure & Clear Caches:**
   - In Admin Panel: set **General Settings** (Logo, Icon, Superadmin-only `admin_login_path`), **SMTP & Turnstile**, **Website Modules**, **ACF Field Groups**, and **Navigation Menus**.
   - Run `php artisan optimize:clear`.
