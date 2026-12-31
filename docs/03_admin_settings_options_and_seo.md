# 03 — Admin Settings, Options Pages & SEO (Core)

## Brief Description
Manages global site configuration, dynamic ACF Options Pages (company info, scripts, social links, section content), and the full SEO/Social/Robots/Sitemap engine.

## Key Files
- `app/Http/Controllers/Admin/SettingController.php` & `resources/views/admin/settings/index.blade.php`
- `app/Http/Controllers/Admin/SmtpSettingsController.php` & `resources/views/admin/settings/smtp.blade.php`
- `app/Http/Controllers/Admin/OptionsController.php` & `resources/views/admin/options/{index,manage}.blade.php`
- `app/Http/Controllers/SeoController.php`
- `resources/views/admin/partials/seo-editor.blade.php`
- `app/Support/ThemeChrome.php` & `resources/views/theme/head.blade.php`

## Implementation Details
1. **General Settings (`SettingController`):**
   - `site_name`, `site_tagline`, `site_icon`, `website_logo`, `search_engine_visibility`, `accessibility_tools_enabled`.
   - `admin_login_path` is rendered and saved **only** when `$user->isSuperAdmin()`.
   - Dedicated sub-pages for Auth Appearance (`authSettings`), WhatsApp Floating Widget (`whatsappSettings`), SMTP & Turnstile (`SmtpSettingsController`).
2. **Options Pages (`OptionsController` & `AcfOptionsPage`):**
   - Supports multiple custom options pages (`acf_options_pages` table).
   - Stores values in `acf_field_values` (`entity_type = 'option'`, `entity_id = 0`) and mirrors scalar values to `settings` where appropriate.
   - Raw script/CSS fields (`head_script`, `body_script`, `search_console`, `custom_css`, `custom_javascript`) can only be modified by `superadmin`.
   - Read anywhere via `option_field('key', $default)` or `get_field('key', 'option')`.
3. **SEO & Social (`seo-editor.blade.php` & `SeoController`):**
   - Per-entity fields on Pages, Services, Blog Posts, CPT Entries, and Taxonomy Terms: `meta_title`, `meta_description`, `meta_keywords`, `canonical_url`, `page_index`, `og_title`, `og_description`, `og_image`, `twitter_card`, `twitter_title`, `twitter_description`, `twitter_image`.
   - `SeoController::robots()` respects `search_engine_visibility` (`1` -> allow + sitemap, `0` -> `Disallow: /`).
   - `SeoController::sitemap()` outputs published & indexable (`page_index = true`) Pages, Services, Blog Posts, and public CPT entries.
   - `ThemeChrome::resolveCanonicalUrl()` appends `?page=N` for paginated views.
