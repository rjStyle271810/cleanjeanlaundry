# 05 — Custom Post Types (CPT) & Taxonomy Admin UI (Core)

## Brief Description
Manages dynamic Custom Post Types and Taxonomies, ensuring CPT list & taxonomy pages share the exact same Admin UI as built-in post types, with clean taxonomy forms (no suggestion cards).

## Key Files
- `app/Http/Controllers/Admin/AcfPostTypeController.php` & `AcfTaxonomyController.php`
- `app/Http/Controllers/Admin/CustomPostController.php`
- `app/Support/CustomPostTypeTableManager.php` & `BuiltinAcfPostTypeSeeder.php`
- `resources/views/admin/cpt/{index,edit,taxonomy}.blade.php`
- `resources/views/admin/blog/categories.blade.php` & `resources/views/admin/services/categories.blade.php`

## Unified Admin UI Rules
1. **CPT Index (`resources/views/admin/cpt/index.blade.php`):**
   - Uses the exact same `.apex-card-header` layout as built-in post types (`section-posts/index.blade.php` / `cms-post-table.blade.php`): status filter tabs (`All`, `Published`, `Scheduled`, `Drafts`, `Trash`) and `Add New <Singular>` button inside `.apex-card-header`, followed by bulk actions, Screen Options, and `.cms-post-table`.
2. **CPT Taxonomy (`resources/views/admin/cpt/taxonomy.blade.php`):**
   - Uses the same `col-lg-5` left add-form + `col-lg-7` right table layout as `blog/categories.blade.php`, with `w-100 py-2` submit button and `.cms-row-actions` (Edit, View, Make Default, Trash/Restore, Delete Permanently).
3. **No Category Suggestions:**
   - The "5 Suggested Categories" cards and helper JS (`applySuggestion`, `applyServiceSuggestion`) are removed from `blog/categories.blade.php` and `services/categories.blade.php`.
