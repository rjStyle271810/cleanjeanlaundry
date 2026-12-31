# 06 — Media Library, Navigation Menus & Classic Editor

## Brief Description
Covers WebP media management, drag-and-drop navigation menus, and the custom rich-text Classic Editor with heading formatting and keyboard shortcuts.

## Key Files
- `app/Http/Controllers/Admin/MediaController.php` & `resources/views/admin/media/{index,modal,crop,uploads}.blade.php`
- `app/Http/Controllers/Admin/MenuController.php` & `resources/views/admin/menus/index.blade.php`
- `public/assets/admin/js/classic-editor.js`, `public/assets/admin/css/admin.css`, `app/Support/RichText.php`

## Implementation Details
- **Media Library Design & Functionality (`MediaController` & `admin/media/*`):**
  - **Workspace & Tabs (`index.blade.php`, `tabs.blade.php`):** Full-width `.media-workspace` with `Uploads`, `Media Library`, and `Trash` views, search bar, type filter (`all`, `images`, `video`, `audio`, `documents`), `YYYY-MM` date filter, Screen Options (columns + per-page default 72), and `Bulk select` mode (`bulk-destroy`, `bulk-restore`, `bulk-force-delete`).
  - **Uploads & Auto-WebP (`store()`):** Supports multi-file drag-and-drop, `Ctrl/Cmd+V` clipboard image paste, and remote image import (`import-image`), max 50 MB (5 MB for image picker). Automatically converts JPEG/JPG/PNG to WebP (quality 85, preserving PNG alpha) in `public/uploads/YYYY/MM/`, records `dimensions` (`WxH`), and keeps `original_backup_path`.
  - **Attachment Details & Cropper (`crop.blade.php`):** Clicking any tile opens attachment details (title, alt text, URL, dimensions, size, Trash/Delete). Cropper.js studio (`crop-save`) supports Free/1:1/4:3/16:9 ratios, ±90° rotation, live preview, and saving cropped WebP output.
  - **Reusable Media Picker (`modal.blade.php`):** `#mediaPickerModal` (90vw × 88vh) provides `Uploads` + `Media Library` tabs, type/date/search filters, multi-select badge support (`.media-multi-badge`), and `#pickerDetails` sidebar for ACF/editor/settings fields.
- **Menus:** Locations `header`, `footer_quick`, `footer_services` with nested `parent_id`, `target`, `css_class`, and `sort_order`.
- **Classic Editor:**
  - `toggleBoldInHeading()` allows wrapping/toggling `<strong>` inside `<h1>`–`<h6>` (outer block tag first, inner inline tag inside) even though headings have bold CSS.
  - `keydown` listener on `[data-rich-visual]` routes `Ctrl/Cmd+B`, `Ctrl/Cmd+I`, `Ctrl/Cmd+U`, `Ctrl/Cmd+K` through `command()` / link modal so shortcuts work identically in headings and paragraphs.
  - `RichText::render()` sanitizes HTML on output and normalizes loose text into `<p>` blocks.
