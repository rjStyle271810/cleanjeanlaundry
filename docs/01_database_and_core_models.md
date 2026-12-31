# 01 — Database Schema & Core Models

## Brief Description
Defines the MySQL database tables, migrations (`database/migrations/`), and Eloquent models (`app/Models/`) that power pages, services, blog/section posts, FAQs, menus, media, settings, SEO, redirects, and dynamic ACF/CPT tables.

## Core Tables & Models
- **Users & Auth:** `users` (`App\Models\User`) — `role` (`superadmin`, `admin`, `editor`, `author`), `username`, `is_active`, `module_permissions` (JSON), `admin_theme`, `display_mode`.
- **Settings:** `settings` (`App\Models\Setting`) — key/value store with `group` (`general`, `smtp`, `turnstile`, `auth_settings`, `whatsapp`, `shared_sections`) and `type`.
- **Built-in Content:**
  - `pages` (`App\Models\Page`) — `title`, `slug`, `original_slug`, `template`, `content`, `excerpt`, `image`, `banner_image`, `status`, `published_at`, `sort_order`, `is_trending`, SEO/OG/Twitter/Canonical/`page_index`, `deleted_at`.
  - `services` (`App\Models\Service`) — same core + `category`, `categories` (JSON), `icon`, `full_description`.
  - `section_posts` (`App\Models\SectionPost`) — `kind` (`banners`, `blog`, `testimonials`), `title`, `slug`, `eyebrow`, `highlight_text`, `content`, `excerpt`, `image`, `banner_image`, `mobile_image`, `button_label`, `button_url`, `secondary_label`, `secondary_url`, `categories` (JSON), `tags` (JSON), SEO fields + `page_index`.
  - `faqs` (`App\Models\Faq`) & `faq_categories` (`App\Models\FaqCategory`).
- **Taxonomies:**
  - `blog_categories` (`App\Models\BlogCategory`), `blog_tags` (`App\Models\BlogTag`), `terms` (`App\Models\Term`) — `taxonomy`, `name`, `slug`, `parent_id`, `description`, `banner_image`, `thumbnail_image`, `sort_order`, SEO fields + `page_index`, `deleted_at`.
- **Navigation & Media:**
  - `menus` (`App\Models\Menu`) & `menu_items` (`App\Models\MenuItem`) — `location` (`header`, `footer_quick`, `footer_services`), `parent_id`, `title`, `url`, `target`, `css_class`, `sort_order`.
  - `media` (`App\Models\Media`) — `title`, `path`, `original_backup_path`, `mime_type`, `alt_text`, WebP conversion support.
- **Leads & Redirects:**
  - `inquiries` (`App\Models\Inquiry`), `redirects` (`App\Models\Redirect`) — `source_path`, `target_url`, `status_code` (`301`/`302`), `hits`, `is_active`.
- **ACF & Dynamic CPTs:**
  - `acf_field_groups` (`AcfFieldGroup`), `acf_fields` (`AcfField`), `acf_field_values` (`AcfFieldValue`), `acf_options_pages` (`AcfOptionsPage`).
  - `acf_post_types` (`AcfPostType`), `acf_taxonomies` (`AcfTaxonomy`), and dynamic `cpt_<key>` tables managed by `App\Support\CustomPostTypeTableManager` (`App\Models\CustomPostEntry`).
