# AGENTS.md — Clean Jean Laundry Laravel CMS Master Execution Guide

> **CRITICAL AGENT RULE:**
> Any step marked `[x]` is **ALREADY COMPLETED AND VERIFIED**.
> **DO NOT re-read, re-check, or re-implement `[x]` items.**
> Always start directly from the **first `[ ]` (incomplete)** item below, and read only the corresponding `docs/` file for that step.

---

## Step-by-Step Work Checklist

### 1. Database & Core Models (`docs/01_database_and_core_models.md`)
- [x] Core CMS tables (`pages`, `services`, `section_posts`, `faqs`, `menus`, `menu_items`, `media`, `settings`, `inquiries`, `redirects`, `users`) & migrations in `database/migrations/`.
- [x] ACF & Dynamic CPT tables (`acf_field_groups`, `acf_fields`, `acf_field_values`, `acf_options_pages`, `acf_post_types`, `acf_taxonomies`, `cpt_<key>`) via `CustomPostTypeTableManager`.

### 2. Admin Auth, RBAC & Security (`docs/02_admin_auth_rbac_and_security.md`)
- [x] Custom `admin_login_path` restricted to `superadmin` only in `resources/views/admin/settings/index.blade.php` and `SettingController::update()`.
- [x] Wrong/unauthenticated admin/login URLs return `404` instead of redirecting (`EnsureAdminAccess`, `routes/web.php`).
- [x] Auth sub-routes (`register`, `forgot-password`, `verify-code`, `reset-password`, `logout`) strip trailing `/login` from `$adminLoginPath` to build `$adminAuthBase`.
- [x] Cloudflare Turnstile (`app/Support/Turnstile.php`) automatically disabled on `APP_ENV=local` and local hosts (`localhost`, `127.0.0.1`, `::1`, `*.local`, `*.test`).

### 3. Admin Settings, Options Pages & SEO (`docs/03_admin_settings_options_and_seo.md`)
- [x] General Settings (`SettingController`), SMTP/Turnstile (`SmtpSettingsController`), Auth Appearance, and WhatsApp Settings.
- [x] Multi-page ACF Options engine (`OptionsController`, `AcfOptionsPage`, `option_field()`) with superadmin-only protection on raw script/CSS fields.
- [x] SEO & Social editor (`seo-editor.blade.php`), `page_index`, canonical URLs, `robots.txt`, and `sitemap.xml` (`SeoController`).

### 4. ACF Engine & Field Types (`docs/04_acf_engine_and_field_types.md`)
- [x] Field groups, location rules, repeaters/subfields, and typed sanitization (`AcfController`, `AcfFieldManager`, `app/helpers.php`).
- [x] Create screens (`PageController::create`, `ServiceController::create`) evaluate `AcfFieldGroup::matchesEntity()` (`template` defaults to `'default'`), `cj_inner_banner` matches `pages`, `services`, `blog`, and `areas`, and `Page Template` dropdown reloads `#page-acf-metaboxes` via AJAX (`PageController::acfMetaboxes`).

### 5. CPT & Taxonomy Admin UI (`docs/05_cpt_and_taxonomy_admin_ui.md`)
- [x] Unified CPT List UI (`resources/views/admin/cpt/index.blade.php`) matching built-in post types (`.apex-card-header` tabs + Add New + `.cms-post-table`).
- [x] Unified CPT Taxonomy UI (`resources/views/admin/cpt/taxonomy.blade.php`) matching built-in `blog/categories.blade.php` (`col-lg-5` / `col-lg-7`, `.cms-row-actions`).
- [x] Removed "5 Suggested Categories" cards and helper JS from `resources/views/admin/blog/categories.blade.php` and `resources/views/admin/services/categories.blade.php`.

### 6. Media, Menus & Classic Editor (`docs/06_media_menus_and_classic_editor.md`)
- [x] Media library with WebP conversion, backup paths, and Cropper.js modal.
- [x] Classic Editor (`public/assets/admin/js/classic-editor.js`, `public/assets/admin/css/admin.css`) supports nested `<strong>` inside `<h1>`–`<h6>` via toolbar **B** button and `Ctrl/Cmd+B/I/U/K` shortcuts.

### 7. Reusable Frontend Integration (`docs/07_reusable_frontend_integration.md`)
- [x] Dynamic logo, favicon, header/footer menus (`ThemeChrome`), `LinkField::format()`, `ContentPermalink` (`urlMode`, `baseSlug`, `blogPrefix`, `servicePrefix`, `customPostUrl`).
- [x] Home About video (`CleanJeanController`, `custom.js`) respects `video_type` (`youtube`/`link` vs `file`) with Shorts/standard YouTube embed + poster + autoplay on click.
- [x] Homepage `.stickypart > .stickycontent` uses pure CSS `position: sticky; top: 0;` (`html { overflow-x: clip; }`), while inner pages (`blog`, `blog-single`, `service-single`) use `StickySidebar` JS (`[data-sticky-sidebar]`).

### 8. Performance, Caching & Deployment (`docs/08_performance_caching_and_deployment.md`)
- [x] `SiteCache` + `FrontendPageCache` (file-backed page cache, dynamic CSRF replacement, `gzencode` compression).
- [x] Eloquent auto-invalidation in `AppServiceProvider`, Admin **Clear Cache** (`SiteCache::clearAll()`), `public/sw.js` (`dv` + `av`), Speculation Rules (`conservative`), `.htaccess` deflate/expires, and `.env` `SESSION_DRIVER=file` / `CACHE_STORE=file`.

### 9. Customer Inquiries & Leads (`docs/09_leads_and_inquiries.md`)
- [x] Forms overview, status workflow (`new`, `in_progress`, `contacted`, `closed`, `trash`), structured lead details (`inquiries/show.blade.php`), bulk actions, and CSV/XLSX export (`LeadWorkbook`).

### 10. Admin Appearance & New Project Setup (`docs/10_new_project_setup_and_appearance.md`)
- [x] Admin Appearance presets & custom colors (`config/admin-themes.php`), Users & Roles, Website Modules, and fresh database migration/seeder workflow.

### 11. Next / Project-Specific Frontend Theme Tasks (Pending)
- [ ] Build or swap project-specific frontend Blade views in `resources/views/theme/pages/` using the integration helpers in `docs/07_reusable_frontend_integration.md` (do not hardcode URLs, menus, logos, or ACF values).
- [ ] When deploying to production (`eclickprojects.com` or `cleanjeanlaundry.ie`), run `php artisan optimize:clear` and verify Turnstile site/secret keys for the target domain in **Admin → Settings → SMTP & Turnstile**.
