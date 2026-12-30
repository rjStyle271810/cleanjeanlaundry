<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfPostType;
use App\Models\AcfTaxonomy;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AcfPostTypeController extends Controller
{
    private const RESERVED_KEYS = [
        'page', 'pages', 'post', 'posts', 'attachment', 'media', 'admin', 'login',
        'register', 'api', 'acf', 'options',
    ];

    public function index(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        \App\Support\BuiltinAcfPostTypeSeeder::ensureSeeded();

        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $counts = [
            'all' => AcfPostType::count(),
            'active' => AcfPostType::where('is_active', true)->count(),
            'inactive' => AcfPostType::where('is_active', false)->count(),
            'trash' => AcfPostType::onlyTrashed()->count(),
        ];

        $query = AcfPostType::query();
        if ($status === 'trash') {
            $query->onlyTrashed();
        } elseif ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('plural_label', 'like', "%{$search}%")
                    ->orWhere('singular_label', 'like', "%{$search}%")
                    ->orWhere('post_type_key', 'like', "%{$search}%");
            });
        }

        $postTypes = $query->orderBy('sort_order')->orderBy('plural_label')->paginate(20)->withQueryString();

        return view('admin.acf.post-types.index', compact('postTypes', 'counts', 'status', 'search'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $postType = new AcfPostType([
            'is_public' => true,
            'hierarchical' => false,
            'publicly_queryable' => true,
            'is_active' => true,
            'url_mode' => 'post_only',
            'supports' => AcfPostType::DEFAULT_SUPPORTS,
            'taxonomies' => [],
        ]);
        $taxonomies = AcfTaxonomy::where('is_active', true)->orderBy('plural_label')->get();

        return view('admin.acf.post-types.edit', compact('postType', 'taxonomies'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $this->validatePayload($request);
        $postType = AcfPostType::create($validated);
        if (!$postType->is_builtin) {
            \App\Support\CustomPostTypeTableManager::ensureTable($postType);
        }
        $this->syncTaxonomyLinks($postType);

        return redirect()
            ->route('admin.acf.post-types.edit', $postType)
            ->with('success', "Post Type \"{$postType->plural_label}\" created.");
    }

    public function edit(Request $request, AcfPostType $postType)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxonomies = AcfTaxonomy::where('is_active', true)->orderBy('plural_label')->get();

        return view('admin.acf.post-types.edit', compact('postType', 'taxonomies'));
    }

    public function update(Request $request, AcfPostType $postType)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $this->validatePayload($request, $postType);
        if ($postType->is_builtin && $postType->post_type_key === 'faqs') {
            $validated['is_public'] = false;
            $validated['publicly_queryable'] = false;
        }
        $postType->update($validated);
        if (!$postType->is_builtin) {
            \App\Support\CustomPostTypeTableManager::ensureTable($postType);
        } else {
            $this->syncBuiltinSettings($postType);
        }
        $this->syncTaxonomyLinks($postType);

        return redirect()
            ->route('admin.acf.post-types.edit', $postType)
            ->with('success', "Post Type \"{$postType->plural_label}\" saved.");
    }

    public function toggle(Request $request, AcfPostType $postType)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $postType->update(['is_active' => !$postType->is_active]);
        if ($postType->is_builtin) {
            $this->syncBuiltinSettings($postType);
        }

        return back()->with('success', 'Post Type status updated.');
    }

    public function destroy(Request $request, AcfPostType $postType)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $postType->delete();

        return redirect()->route('admin.acf.post-types.index')->with('success', 'Post Type moved to Trash.');
    }

    public function restore(Request $request, int $id)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        AcfPostType::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.acf.post-types.index', ['status' => 'trash'])->with('success', 'Post Type restored.');
    }

    public function forceDelete(Request $request, int $id)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $postType = AcfPostType::onlyTrashed()->findOrFail($id);
        if (!$postType->is_builtin) {
            \App\Support\CustomPostTypeTableManager::dropTable($postType);
        }
        $postType->forceDelete();

        return redirect()->route('admin.acf.post-types.index', ['status' => 'trash'])->with('success', 'Post Type deleted permanently.');
    }

    private function validatePayload(Request $request, ?AcfPostType $existing = null): array
    {
        $rawKey = strtolower(trim((string) $request->input('post_type_key', '')));
        if ($rawKey === '') {
            $rawKey = (string) $request->input('singular_label', '');
        }
        $normalizedKey = substr(preg_replace('/[^a-z0-9_-]+/', '_', Str::slug($rawKey, '_')), 0, 20);
        $request->merge(['post_type_key' => $normalizedKey]);

        $rawBase = trim((string) $request->input('base_slug', ''), '/');
        if ($rawBase !== '') {
            $request->merge(['base_slug' => Str::slug($rawBase)]);
        }

        $validated = $request->validate([
            'plural_label' => 'required|string|max:120',
            'singular_label' => 'required|string|max:120',
            'post_type_key' => [
                'required',
                'string',
                'max:20',
                'regex:/^[a-z0-9][a-z0-9_-]*$/',
                Rule::notIn(self::RESERVED_KEYS),
                Rule::unique('acf_post_types', 'post_type_key')->ignore($existing?->id),
            ],
            'description' => 'nullable|string|max:1000',
            'menu_icon' => 'nullable|string|max:120',
            'sort_order' => 'nullable|integer|min:0|max:9999',
            'taxonomies' => 'nullable|array',
            'taxonomies.*' => 'string|max:32',
            'supports' => 'nullable|array',
            'supports.*' => 'string|in:' . implode(',', array_keys(AcfPostType::AVAILABLE_SUPPORTS)),
            'base_slug' => 'nullable|string|max:120',
            'url_mode' => 'nullable|in:cat_subcat_post,cat_post,post_only,slug_only',
        ]);

        $publiclyQueryable = $request->boolean('publicly_queryable');
        $submittedTax = array_values(array_unique(array_filter((array) ($validated['taxonomies'] ?? []))));

        // Rule: When Publicly Queryable is false, user cannot add new taxonomies,
        // while previously linked taxonomies remain preserved unless explicitly removed.
        if (!$publiclyQueryable && $existing) {
            $existingTax = array_values(array_filter((array) $existing->taxonomies));
            $submittedTax = array_values(array_intersect($submittedTax, $existingTax));
        } elseif (!$publiclyQueryable && !$existing) {
            $submittedTax = [];
        }

        $supports = array_values(array_unique(array_filter((array) ($validated['supports'] ?? AcfPostType::DEFAULT_SUPPORTS))));
        if (!in_array('title', $supports, true)) {
            array_unshift($supports, 'title');
        }

        $urlMode = $validated['url_mode'] ?? 'post_only';
        if (empty($submittedTax) && in_array($urlMode, ['cat_subcat_post', 'cat_post'], true)) {
            $urlMode = 'post_only';
        }

        $sortOrder = $request->filled('sort_order')
            ? (int) $validated['sort_order']
            : ($existing ? (int) $existing->sort_order : ((int) (AcfPostType::max('sort_order') ?? 0) + 1));

        return [
            'plural_label' => $validated['plural_label'],
            'singular_label' => $validated['singular_label'],
            'post_type_key' => $validated['post_type_key'],
            'description' => $validated['description'] ?? null,
            'menu_icon' => trim((string) ($validated['menu_icon'] ?? '')) ?: null,
            'sort_order' => $sortOrder,
            'taxonomies' => $submittedTax,
            'is_public' => $request->boolean('is_public'),
            'hierarchical' => $request->boolean('hierarchical'),
            'publicly_queryable' => $publiclyQueryable,
            'supports' => $supports,
            'base_slug' => $urlMode === 'slug_only'
                ? null
                : (($validated['base_slug'] ?? '') !== '' ? $validated['base_slug'] : $validated['post_type_key']),
            'url_mode' => $urlMode,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function syncBuiltinSettings(AcfPostType $postType): void
    {
        $key = $postType->post_type_key;
        \App\Models\Setting::set("module_enabled_{$key}", $postType->is_active ? '1' : '0', 'website_modules');
        if (in_array($key, ['blog', 'services'], true)) {
            \App\Models\Setting::set("{$key}_url_base", $postType->effectiveBaseSlug(), 'website_modules');
            \App\Models\Setting::set("{$key}_url_mode", $postType->url_mode ?: 'post_only', 'website_modules');
            \App\Models\Setting::set("{$key}_use_category", ($postType->url_mode ?? 'post_only') !== 'post_only' ? '1' : '0', 'website_modules');
        }
        $taxes = (array) ($postType->taxonomies ?? []);
        if ($key === 'blog') {
            \App\Models\Setting::set('blog_category_enabled', in_array('blog_category', $taxes, true) ? '1' : '0', 'website_modules');
            \App\Models\Setting::set('blog_tag_enabled', in_array('blog_tag', $taxes, true) ? '1' : '0', 'website_modules');
        } elseif ($key === 'services') {
            \App\Models\Setting::set('services_category_enabled', in_array('service_category', $taxes, true) ? '1' : '0', 'website_modules');
        } elseif ($key === 'faqs') {
            \App\Models\Setting::set('faq_category_enabled', in_array('faq_category', $taxes, true) ? '1' : '0', 'website_modules');
        }
    }

    private function syncTaxonomyLinks(AcfPostType $postType): void
    {
        $linkedKeys = array_values(array_filter((array) $postType->taxonomies));
        $key = $postType->post_type_key;

        AcfTaxonomy::all()->each(function (AcfTaxonomy $tax) use ($linkedKeys, $key) {
            $postTypes = array_values(array_filter((array) $tax->post_types));
            $shouldLink = in_array($tax->taxonomy_key, $linkedKeys, true);
            $hasLink = in_array($key, $postTypes, true);

            if ($shouldLink && !$hasLink) {
                $postTypes[] = $key;
                $tax->update(['post_types' => array_values(array_unique($postTypes))]);
            } elseif (!$shouldLink && $hasLink) {
                $tax->update(['post_types' => array_values(array_diff($postTypes, [$key]))]);
            }
        });
    }
}



