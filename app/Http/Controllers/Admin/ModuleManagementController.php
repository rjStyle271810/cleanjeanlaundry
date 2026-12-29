<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class ModuleManagementController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);

        $query = User::where('role', '!=', 'superadmin')
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'editor' THEN 2 WHEN 'author' THEN 3 WHEN 'subscriber' THEN 4 ELSE 5 END")
            ->orderBy('name');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = trim((string) $request->input('role'))) {
            $query->where('role', $role);
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, 'modules', 15, 1, 200);
        $users = $query->paginate($perPage)->withQueryString();
        $modules = User::AVAILABLE_MODULES;

        return view('admin.modules.index', compact('users', 'modules'));
    }

    public function edit(Request $request, User $user)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);
        abort_if($user->role === 'superadmin', 403);

        $modules = User::AVAILABLE_MODULES;
        $permissionGroups = User::allPermissionGroups();

        return view('admin.modules.edit', compact('user', 'modules', 'permissionGroups'));
    }

    public function update(Request $request, User $user)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);
        abort_if($user->role === 'superadmin', 403);

        $data = [];
        if ($request->hasAny(['name', 'email', 'role', 'status'])) {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email,' . $user->id,
                'role' => 'required|in:admin,editor,author,subscriber',
                'status' => 'required|in:active,inactive',
            ]);
            $data = $validated;
        }

        $targetRole = $data['role'] ?? $user->role;

        if ($request->has('permissions')) {
            $rawPerms = (array) $request->input('permissions', []);
            $granular = [];
            $allActions = ['read', 'write', 'publish', 'delete', 'delete_permanently'];

            foreach (User::allPermissionGroups() as $group) {
                foreach ($group['modules'] as $modKey => $meta) {
                    if ($targetRole === 'author' && !in_array($modKey, ['dashboard', 'blog'], true)) {
                        continue;
                    }
                    $modInput = (array) ($rawPerms[$modKey] ?? []);
                    $modFlags = [];
                    $hasAny = false;
                    foreach ($meta['actions'] as $act) {
                        $flag = !empty($modInput[$act]);
                        $modFlags[$act] = $flag;
                        if ($flag) {
                            $hasAny = true;
                        }
                    }
                    if ($hasAny || !empty($meta['parent'])) {
                        $granular[$modKey] = $modFlags;
                    }
                }
            }
            $data['module_permissions'] = $granular;
        } else {
            $allowedKeys = array_keys(User::AVAILABLE_MODULES);
            $selected = array_values(array_intersect(
                $allowedKeys,
                (array) $request->input('modules', [])
            ));

            if ($targetRole === 'author') {
                $selected = array_values(array_intersect($selected, ['dashboard', 'blog']));
            }

            $data['module_permissions'] = $selected;
        }

        $user->update($data);

        return redirect()
            ->route('admin.modules.edit', $user)
            ->with('success', 'User profile and module permissions updated for ' . ($user->display_name ?? $user->name) . '.');
    }

    public function duplicate(Request $request, User $user)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);
        abort_if($user->role === 'superadmin', 403);

        $baseName = $user->display_name ?? $user->name;
        [$local, $domain] = array_pad(explode('@', $user->email, 2), 2, 'example.com');
        $suffix = strtolower(\Illuminate\Support\Str::random(4));
        $newEmail = $local . '+copy-' . $suffix . '@' . $domain;
        while (User::where('email', $newEmail)->exists()) {
            $newEmail = $local . '+copy-' . strtolower(\Illuminate\Support\Str::random(6)) . '@' . $domain;
        }

        $copy = User::create([
            'name' => $baseName . ' (Copy)',
            'display_name' => $baseName . ' (Copy)',
            'email' => $newEmail,
            'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(20)),
            'role' => $user->role,
            'status' => $user->status,
            'module_permissions' => $user->module_permissions,
        ]);

        return redirect()
            ->route('admin.modules.edit', $copy)
            ->with('success', "Duplicated {$baseName} with all module permissions. Update email & password as needed.");
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);
        abort_if($user->role === 'superadmin' || $user->id === $request->user()->id, 403);

        $label = $user->display_name ?? $user->name;
        $user->delete();

        return redirect()
            ->route('admin.modules.index')
            ->with('success', "User {$label} has been deleted.");
    }

    public const WEBSITE_MODULES = [
        'menus' => ['label' => 'Navigation Menus', 'icon' => 'fa-bars', 'desc' => 'Header & footer navigation menu builder.'],
        'pages' => ['label' => 'Pages', 'icon' => 'fa-file-lines', 'desc' => 'Static and ACF-driven website pages.', 'has_duplicate_toggle' => true, 'has_reorder_toggle' => true, 'has_banner_content_toggle' => true],
        'banners' => ['label' => 'Banners', 'icon' => 'fa-images', 'desc' => 'Homepage hero banners & slides.', 'has_duplicate_toggle' => true, 'has_reorder_toggle' => true],
        'blog' => [
            'label' => 'Blog',
            'icon' => 'fa-newspaper',
            'desc' => 'Blog articles, categories, and tags.',
            'has_category_toggle' => true,
            'cat_enabled_key' => 'blog_category_enabled',
            'cat_enabled_default' => '1',
            'has_tag_toggle' => true,
            'tag_enabled_key' => 'blog_tag_enabled',
            'tag_enabled_default' => '1',
            'has_duplicate_toggle' => true,
            'has_reorder_toggle' => true,
            'cat_key' => 'blog_use_category',
            'prefix' => 'blog',
        ],
        'services' => [
            'label' => 'Services',
            'icon' => 'fa-briefcase',
            'desc' => 'Service listings and service categories.',
            'has_category_toggle' => true,
            'cat_enabled_key' => 'services_category_enabled',
            'cat_enabled_default' => '1',
            'has_duplicate_toggle' => true,
            'has_reorder_toggle' => true,
            'cat_key' => 'services_use_category',
            'prefix' => 'services',
        ],
        'faqs' => [
            'label' => 'FAQs',
            'icon' => 'fa-circle-question',
            'desc' => 'Frequently asked questions & answers.',
            'has_category_only' => true,
            'cat_enabled_key' => 'faq_category_enabled',
            'cat_enabled_default' => '0',
            'has_duplicate_toggle' => true,
            'has_reorder_toggle' => true,
        ],
        'testimonials' => ['label' => 'Testimonials', 'icon' => 'fa-quote-left', 'desc' => 'Client testimonials & reviews.', 'has_duplicate_toggle' => true, 'has_reorder_toggle' => true],
        'inquiries' => ['label' => 'Leads / Inquiries', 'icon' => 'fa-envelope-open-text', 'desc' => 'Contact form submissions and leads.'],
    ];

    public function websiteModules(Request $request)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);

        $settings = \App\Models\Setting::where('group', 'website_modules')->pluck('value', 'key');
        $websiteModules = $this->resolvedWebsiteModules();

        return view('admin.modules.website', compact('settings', 'websiteModules'));
    }

    private function resolvedWebsiteModules(): array
    {
        $modules = self::WEBSITE_MODULES;

        if (\Illuminate\Support\Facades\Schema::hasTable('acf_post_types')) {
            $publicBuiltins = \App\Models\AcfPostType::where('is_builtin', true)
                ->where('is_public', true)
                ->where('publicly_queryable', true)
                ->pluck('post_type_key')
                ->all();
            foreach ($publicBuiltins as $builtinKey) {
                if (isset($modules[$builtinKey])) {
                    $modules[$builtinKey]['has_banner_content_toggle'] = true;
                }
            }

            $customTypes = \App\Models\AcfPostType::where('is_builtin', false)
                ->orderBy('sort_order')
                ->orderBy('plural_label')
                ->get();

            foreach ($customTypes as $pt) {
                $key = 'cpt_' . $pt->post_type_key;
                $taxList = [];
                foreach ($pt->linkedTaxonomies() as $tax) {
                    $taxList[] = [
                        'key' => $tax->taxonomy_key,
                        'label' => $tax->plural_label,
                        'setting_key' => "{$key}_tax_{$tax->taxonomy_key}_enabled",
                    ];
                }

                $modules[$key] = [
                    'label' => $pt->plural_label,
                    'icon' => $pt->menu_icon ?: 'fa-solid fa-thumbtack',
                    'desc' => $pt->description ?: 'Custom Post Type (' . $pt->post_type_key . ')',
                    'has_duplicate_toggle' => true,
                    'has_reorder_toggle' => true,
                    'has_banner_content_toggle' => (bool) ($pt->is_public && $pt->publicly_queryable),
                    'custom_taxonomies' => $taxList,
                ];
            }
        }

        return $modules;
    }

    public function updateWebsiteModules(Request $request)
    {
        abort_unless($request->user()?->role === 'superadmin', 403);

        $websiteModules = $this->resolvedWebsiteModules();
        foreach ($websiteModules as $modKey => $modMeta) {
            \App\Models\Setting::set("module_enabled_{$modKey}", $request->boolean("module_enabled_{$modKey}") ? '1' : '0', 'website_modules');
            if (!empty($modMeta['has_duplicate_toggle'])) {
                \App\Models\Setting::set("module_duplicate_{$modKey}", $request->boolean("module_duplicate_{$modKey}") ? '1' : '0', 'website_modules');
            }
            if (!empty($modMeta['has_reorder_toggle'])) {
                \App\Models\Setting::set("module_reorder_{$modKey}", $request->boolean("module_reorder_{$modKey}") ? '1' : '0', 'website_modules');
            }
            if (!empty($modMeta['has_banner_content_toggle'])) {
                \App\Models\Setting::set("module_banner_content_{$modKey}", $request->boolean("module_banner_content_{$modKey}") ? '1' : '0', 'website_modules');
            }
            foreach (($modMeta['custom_taxonomies'] ?? []) as $ct) {
                \App\Models\Setting::set($ct['setting_key'], $request->boolean($ct['setting_key']) ? '1' : '0', 'website_modules');
            }
        }

        $extraToggles = [
            'blog_category_enabled',
            'blog_tag_enabled',
            'services_category_enabled',
            'faq_category_enabled',
        ];

        foreach ($extraToggles as $key) {
            \App\Models\Setting::set($key, $request->boolean($key) ? '1' : '0', 'website_modules');
        }

        $reserved = ['admin', 'login', 'register', 'forgot-password', 'api', 'faqs', 'contact', 'about', 'our-approach', 'privacy'];
        foreach (['blog' => 'blog', 'services' => 'services'] as $mod => $defaultBase) {
            if (!$request->has("{$mod}_url_base") && !$request->has("{$mod}_url_mode") && !$request->has("{$mod}_use_category")) {
                continue;
            }

            if ($request->has("{$mod}_url_base")) {
                $rawBase = \Illuminate\Support\Str::slug((string) $request->input("{$mod}_url_base", $defaultBase));
                $safeBase = ($rawBase !== '' && !in_array($rawBase, $reserved, true)) ? $rawBase : $defaultBase;
                \App\Models\Setting::set("{$mod}_url_base", $safeBase, 'website_modules');
            }

            $mode = (string) $request->input("{$mod}_url_mode", '');
            if (!in_array($mode, ['cat_subcat_post', 'cat_post', 'post_only'], true)) {
                $mode = $request->boolean("{$mod}_use_category") ? 'cat_subcat_post' : 'post_only';
            }
            if ($request->has("{$mod}_use_category") && !$request->boolean("{$mod}_use_category")) {
                $mode = 'post_only';
            }
            \App\Models\Setting::set("{$mod}_url_mode", $mode, 'website_modules');
            \App\Models\Setting::set("{$mod}_use_category", $mode !== 'post_only' ? '1' : '0', 'website_modules');
        }

        if ($request->boolean('services_use_category')) {
            \App\Models\Setting::set('services_category_enabled', '1', 'website_modules');
        }
        if ($request->boolean('blog_use_category')) {
            \App\Models\Setting::set('blog_category_enabled', '1', 'website_modules');
        }
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Website module settings saved.',
            ]);
        }

        return redirect()
            ->route('admin.modules.website')
            ->with('success', 'Website module settings updated.');
    }
}

