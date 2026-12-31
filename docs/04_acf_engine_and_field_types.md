# 04 — ACF Engine & Field Types

## Brief Description
WordPress-style Advanced Custom Fields (ACF) engine supporting field groups, OR/AND location rules, nested repeaters/groups/flexible content, and typed field sanitization/formatting.

## Key Files
- `app/Http/Controllers/Admin/AcfController.php` & `AcfToolsController.php`
- `app/Services/AcfFieldManager.php`
- `app/Models/{AcfFieldGroup,AcfField,AcfFieldValue}.php`
- `resources/views/admin/acf/{index,create,edit,builder,metabox,field-wrapper,field-control,tools}.blade.php`
- `app/helpers.php` (`get_field`, `the_field`, `option_field`, `have_rows`, `the_row`, `get_sub_field`, `get_taxonomy_field`)

## Field Groups & Location Rules (`AcfFieldGroup::matchesEntity`)
- Location rules are an array of rule groups (**OR** between groups, **AND** within a group).
- Supported `param` values: `page` (by ID or slug/`original_slug`), `template` (blank/`null` defaults to `'default'`), `post_type` (`pages`, `services`, `blog`, `banners`, `testimonials`, `faqs`, `cpt_<key>`), `taxonomy` (`all`, `category`, `tag`, or specific taxonomy key), and `options_page` (`global_options` or custom options page slug).
- `Inner Banner` (`cj_inner_banner`) matches `pages` (excluding `home` and `wedding-dress-cleaning`) as well as `services`, `blog`, and `areas`.
- `PageController::create()`, `ServiceController::create()`, `SectionPostController::create()`, and `CustomPostController::edit()` all evaluate `matchesEntity()` for new records (defaulting new pages to `template = 'default'`).
- Changing `Page Template` on `pages/create` or `pages/edit` dynamically reloads `#page-acf-metaboxes` via AJAX (`GET /admin/pages/acf-metaboxes`, `PageController::acfMetaboxes()`), hiding `Default Page` fields when another template is selected and re-initializing `.classic-editor` (`window.initClassicEditors()`).
- Supports Trash/Restore, field moving between groups, and JSON import/export (`AcfToolsController`).

## Field Types, Storage & Sanitization (`AcfFieldManager::getFieldTypes` & `sanitizeFieldValue`)
- **Basic:** `text`, `textarea` (`new_lines`: `br`, `wpautop`, `''` via `AcfField::formatTextarea()`), `number`, `range`, `email`, `url`, `password`.
- **Choice:** `select` (single scalar or multi-select array; `choices` parsed from `key : Label` lines or array), `checkbox` (JSON array), `radio` (scalar), `button_group`, `true_false` (stored as `1`/`0`, returned as `bool`).
- **Content & Media:** `wysiwyg` (`RichText`), `image` / `file` (Media ID or relative `uploads/...` path), `gallery` (JSON array of paths/URLs), `oembed`.
- **Relational & Pickers:** `link` (`['title' => ..., 'url' => ..., 'target' => '_self'|'_blank']`), `google_map` (`['address', 'lat', 'lng', 'zoom']`), `date_picker`, `time_picker`, `date_time_picker`, `color_picker`.
- **Layout & Modular:** `tab`, `message`, `group` (associative array), `repeater` (array of row arrays, empty rows stripped), `flexible_content` (array of layout blocks).
- **Formatting & Caching:** `AcfFieldValue::getFormattedValueAttribute()` decodes JSON/booleans/numbers based on `$this->field?->type`. `AcfFieldValue::cachedOptions()` caches `entity_type = 'option'` (`entity_id = 0`) and auto-forgets on save/delete.
