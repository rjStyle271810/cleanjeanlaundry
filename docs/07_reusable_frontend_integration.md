# 07 — Reusable Frontend Integration Contract (Design-Agnostic)

## Brief Description
Defines how any frontend theme (regardless of visual design) reads dynamic CMS data: logos, menus, link/button fields, select fields, ACF repeaters/values, post types, and dynamic URL structures.

## Key Files
- `app/Support/ThemeChrome.php`
- `app/Support/LinkField.php`
- `app/Support/ContentPermalink.php`
- `app/Support/SocialIcon.php`
- `app/helpers.php`
- `app/Http/Controllers/CleanJeanController.php` & `FrontendController.php`

## Standard Integration Patterns (Use in Any Frontend Theme)
1. **Logo & Favicon:**
   - `Setting::get('website_logo')` & `Setting::get('site_icon')` resolved via `Media::where('path', ...)->first()?->url` (or `ThemeChrome::buildChrome()`).
2. **Header & Footer Menus:**
   - `Menu::byLocation('header' | 'footer_quick' | 'footer_services')` rendered recursively via `theme.menu` using `ThemeChrome::resolveLink(...)` for safe URLs and `css_class`/`target`.
3. **Link Field -> Button Rendering:**
   - Always format ACF link arrays with `LinkField::format($value, $fallbackLabel, $fallbackUrl)` -> returns `['title', 'url', 'target']` or `null`. Render `<a href="{{ $btn['url'] }}" @if($btn['target'] === '_blank') target="_blank" rel="noopener" @endif>{{ $btn['title'] }}</a>`.
4. **Select Field Value Rendering:**
   - `get_field('field_name', $entity)` / `option_field('field_name')` returns the selected option key/value directly (e.g. `video_type` = `'youtube'`/`'link'` vs `'file'`, `whatsapp_position` = `'bottom-right'`). Always branch frontend rendering strictly on the selected value (e.g. `in_array($videoType, ['youtube', 'link', 'youtube link'], true)`), even if other sibling fields also contain old data.
5. **ACF Values & Repeaters:**
   - Use `get_field($name, $entity, $default)`, `option_field($name, $default)`, or `have_rows($name, $entity)` + `get_sub_field($subName)` for repeaters.
   - Resolve image/file fields with `ThemeChrome::resolveBannerImageUrl($val)` (handles numeric Media ID, relative `uploads/...`, or full URL).
6. **Post Type & CPT URL Structure (`ContentPermalink`):**
   - `ContentPermalink::urlMode($module)` (`slug_only`, `post_only`, `cat_post`, `cat_subcat_post`) and `ContentPermalink::baseSlug($module)` control both frontend routing (`routes/web.php`) and generated URLs (`ContentPermalink::url()`, `blogUrl()`, `customPostUrl()`, `blogPrefix()`, `servicePrefix()`).
   - Never hardcode `/blog/` or `/services/` in URLs or admin permalink prefixes—always use `ContentPermalink` helpers.
