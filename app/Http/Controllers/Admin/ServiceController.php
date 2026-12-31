<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfField;
use App\Models\AcfFieldGroup;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new \Illuminate\Routing\Controllers\Middleware(
                function ($request, $next) {
                    abort_unless(\App\Support\ContentPermalink::isServicesCategoryEnabled(), 404);
                    return $next($request);
                },
                only: [
                    'categories', 'storeCategory', 'editCategory', 'updateCategory',
                    'destroyCategory', 'makeDefaultCategory', 'duplicateCategory',
                    'restoreCategory', 'forceDeleteCategory',
                ]
            ),
        ];
    }
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $counts = [
            'all' => Service::withoutTrashed()->count(),
            'published' => Service::withoutTrashed()->where('status', 'published')->publicationDue()->count(),
            'draft' => Service::withoutTrashed()->where('status', 'draft')->count(),
            'trash' => Service::onlyTrashed()->count(),
        ];

        $query = Service::query();

        if ($status === 'trash') {
            $query->onlyTrashed()->orderBy('deleted_at', 'desc');
        } elseif ($status === 'scheduled') {
            $query->scheduled();
        } elseif ($status === 'published') {
            $query->where('status', 'published')->publicationDue();
        } elseif ($status === 'draft') {
            $query->where('status', 'draft');
        } else {
            $query->withoutTrashed();
        }

        if ($status !== 'trash') {
            \App\Support\ModuleOrdering::applyAdminListSort($query, $request, 'services', [
                'title' => 'title',
                'date' => 'created_at',
            ]);
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, 'services', 20, 1, 200);
        $services = $query->with('author')->paginate($perPage)->withQueryString();

        return view('admin.services.index', compact('services', 'counts', 'status', 'perPage'));
    }

    public function create()
    {
        $service = new Service();
        $matchingGroups = AcfFieldGroup::with(['fields.subFields'])
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->get()
            ->filter(fn ($group) => $group->matchesEntity($service, 'services'));
        $fieldValues = [];
        return view('admin.services.create', compact('service', 'matchingGroups', 'fieldValues'));
    }

    public function store(Request $request)
    {
        if ($request->has('slug')) {
            $rawSlug = trim((string) $request->input('slug', ''));
            $request->merge([
                'slug' => \Illuminate\Support\Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('title', '')),
            ]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:services,slug',
            'category' => 'nullable|string|max:100',
            'categories' => 'nullable|array|min:1|max:10',
            'categories.*' => 'required|string|max:100|distinct',
            'short_description' => 'nullable|string',
            'full_description' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'banner_image' => 'nullable|string|max:255',
            'gallery' => 'nullable|array|max:20',
            'gallery.*' => 'nullable|string|max:255',
            'features' => 'nullable|array',
            'status' => 'required|in:published,draft',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string',
            'og_image' => 'nullable|string',
            'canonical_url' => 'nullable|string',
            'page_index' => 'nullable|boolean',
            'twitter_card' => 'sometimes|required|in:summary,summary_large_image',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string',
            'twitter_image' => 'nullable|string|max:255',
            'acf' => 'nullable|array',
            'acf.*' => 'nullable',
            'acf.*.title' => 'nullable|string|max:255',
            'acf.*.url' => ['nullable', 'string', 'max:2048'],
            'acf.*.target' => 'nullable|string|max:20',
        ]);

        if (empty($validated['slug'])) {
            $validated['slug'] = \Illuminate\Support\Str::slug($validated['title']);
        }

        if ($request->has('gallery_present')) {
            $validated['gallery'] = array_values(array_filter($validated['gallery'] ?? []));
        }

        if (isset($validated['categories']) && !empty($validated['categories'])) {
            $validated['category'] = reset($validated['categories']);
        } elseif (isset($validated['category']) && $validated['category'] !== '') {
            $validated['categories'] = [$validated['category']];
        } else {
            $defaultCat = \App\Support\DefaultCategoryResolver::defaultSlug('service_category') ?? 'general';
            $validated['category'] = $defaultCat;
            $validated['categories'] = [$defaultCat];
        }
        $validated['is_trending'] = $request->boolean('is_trending');
        $service = Service::create($validated + ['author_id' => $request->user()->id]);

        if ($request->has('acf') || $request->has('acf_present')) {
            $service->sync_custom_fields($request->input('acf', []), $request->input('acf_present', []), 'services');
        }

        if ($request->input('submit_action') === 'save_close') {
            return redirect()->route('admin.services.index')->with('success', 'Service "' . $service->title . '" created successfully.');
        }

        return redirect()->route('admin.services.edit', $service)->with('success', 'Service "' . $service->title . '" created successfully.');
    }

    public function categories(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = trim((string) $request->input('search'));
        $counts = [
            'all' => \App\Models\Term::where('taxonomy', 'service_category')->count(),
            'trash' => \App\Models\Term::onlyTrashed()->where('taxonomy', 'service_category')->count(),
        ];
        $query = ($status === 'trash'
            ? \App\Models\Term::onlyTrashed()->where('taxonomy', 'service_category')
            : \App\Models\Term::where('taxonomy', 'service_category'))
            ->with('parent');
        \App\Support\ModuleOrdering::applyFrontendOrder($query, 'service_categories');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->get();
        $allCategories = \App\Models\Term::where('taxonomy', 'service_category')->orderBy('name')->get();
        $parentCategories = $allCategories;

        $services = Service::withoutTrashed()->get();
        $categories->each(function ($cat) use ($services) {
            $cat->services_count = $services->filter(function ($s) use ($cat) {
                $cats = array_map('strtolower', (array) ($s->categories ?? []));
                return in_array(strtolower($cat->slug), $cats, true)
                    || in_array(strtolower($cat->name), $cats, true)
                    || strtolower((string) $s->category) === strtolower($cat->slug)
                    || strtolower((string) $s->category) === strtolower($cat->name);
            })->count();
            $cat->banner_image = $cat->get_field('banner_image');
            $cat->thumbnail_image = $cat->get_field('thumbnail_image');
        });

        $suggestions = [
            ['name' => 'Accommodation Support', 'slug' => 'accommodation-support', 'description' => 'Guidance and practical support for assisted and independent living accommodations.'],
            ['name' => 'Domestic Cleaning', 'slug' => 'domestic-cleaning', 'description' => 'Regular household, kitchen, bathroom, and deep cleaning services.'],
            ['name' => 'NDIS Supported Living', 'slug' => 'ndis-supported-living', 'description' => 'Tailored NDIS-aligned support for comfortable daily living at home.'],
            ['name' => 'Respite & Short-Term Care', 'slug' => 'respite-short-term-care', 'description' => 'Flexible short-term accommodation and respite support for participants.'],
            ['name' => 'Garden & Exterior Maintenance', 'slug' => 'garden-exterior-maintenance', 'description' => 'Outdoor upkeep, lawn care, and exterior property maintenance.'],
        ];

        $defaultCategoryId = \App\Support\DefaultCategoryResolver::defaultId('service_category');

        return view('admin.services.categories', compact('categories', 'allCategories', 'parentCategories', 'suggestions', 'search', 'status', 'counts', 'defaultCategoryId'));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => 'nullable|string|max:191',
            'parent_id' => 'nullable|exists:terms,id',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|string|max:500',
            'thumbnail_image' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string|max:255',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string',
            'og_image' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|string|max:255',
            'twitter_card' => 'sometimes|required|in:summary,summary_large_image',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string',
            'twitter_image' => 'nullable|string|max:255',
            'page_index' => 'nullable|boolean',
        ]);

        $slug = \Illuminate\Support\Str::slug($validated['slug'] ?: $validated['name']);
        $base = $slug ?: 'service-category';
        $i = 1;
        while (\App\Models\Term::where('taxonomy', 'service_category')->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $term = \App\Models\Term::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'taxonomy' => 'service_category',
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'og_image' => $validated['og_image'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'twitter_card' => $validated['twitter_card'] ?? 'summary_large_image',
            'twitter_title' => $validated['twitter_title'] ?? null,
            'twitter_description' => $validated['twitter_description'] ?? null,
            'twitter_image' => $validated['twitter_image'] ?? null,
            'page_index' => $validated['page_index'] ?? true,
        ]);

        if (!empty($validated['banner_image'])) {
            $term->update_field('banner_image', $validated['banner_image']);
        }
        if (!empty($validated['thumbnail_image'])) {
            $term->update_field('thumbnail_image', $validated['thumbnail_image']);
        }

        return redirect()->route('admin.services.categories')->with('success', 'Service category created.');
    }

    public function editCategory(\App\Models\Term $term)
    {
        abort_unless($term->taxonomy === 'service_category', 404);
        $parentCategories = \App\Models\Term::where('taxonomy', 'service_category')
            ->where('id', '!=', $term->id)
            ->orderBy('name')
            ->get();
        $term->banner_image = $term->get_field('banner_image');
        $term->thumbnail_image = $term->get_field('thumbnail_image');

        return view('admin.services.categories-edit', ['category' => $term, 'parentCategories' => $parentCategories]);
    }

    public function updateCategory(Request $request, \App\Models\Term $term)
    {
        abort_unless($term->taxonomy === 'service_category', 404);
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => 'required|string|max:191',
            'parent_id' => 'nullable|exists:terms,id',
            'description' => 'nullable|string',
            'banner_image' => 'nullable|string|max:500',
            'thumbnail_image' => 'nullable|string|max:500',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string|max:255',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string',
            'og_image' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|string|max:255',
            'twitter_card' => 'sometimes|required|in:summary,summary_large_image',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string',
            'twitter_image' => 'nullable|string|max:255',
            'page_index' => 'nullable|boolean',
        ]);

        $slug = \Illuminate\Support\Str::slug($validated['slug']);
        $base = $slug ?: 'service-category';
        $i = 1;
        while (\App\Models\Term::where('taxonomy', 'service_category')->where('slug', $slug)->where('id', '!=', $term->id)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $term->update([
            'name' => $validated['name'],
            'slug' => $slug,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'meta_title' => $validated['meta_title'] ?? null,
            'meta_description' => $validated['meta_description'] ?? null,
            'meta_keywords' => $validated['meta_keywords'] ?? null,
            'og_title' => $validated['og_title'] ?? null,
            'og_description' => $validated['og_description'] ?? null,
            'og_image' => $validated['og_image'] ?? null,
            'canonical_url' => $validated['canonical_url'] ?? null,
            'twitter_card' => $validated['twitter_card'] ?? ($term->twitter_card ?? 'summary_large_image'),
            'twitter_title' => $validated['twitter_title'] ?? null,
            'twitter_description' => $validated['twitter_description'] ?? null,
            'twitter_image' => $validated['twitter_image'] ?? null,
            'page_index' => array_key_exists('page_index', $validated) ? (bool) $validated['page_index'] : $term->page_index,
        ]);

        $term->update_field('banner_image', $validated['banner_image'] ?? null);
        $term->update_field('thumbnail_image', $validated['thumbnail_image'] ?? null);

        return redirect()->route('admin.services.categories')->with('success', 'Service category updated.');
    }

    public function destroyCategory(\App\Models\Term $term)
    {
        abort_unless($term->taxonomy === 'service_category', 404);
        if (\App\Support\DefaultCategoryResolver::isDefault('service_category', $term->id)) {
            return back()->with('error', 'The default service category cannot be removed. Make another category default first.');
        }
        $term->delete();
        return redirect()->route('admin.services.categories')->with('success', 'Service category moved to Trash.');
    }

    public function duplicateCategory(Request $request, Term $term)
    {
        abort_unless($request->user()?->canDuplicateModule('services.categories'), 403);
        abort_unless($term->taxonomy === 'service_category', 404);

        $copy = $term->replicate();
        $copy->name = $term->name . ' (Copy)';
        $base = \Illuminate\Support\Str::slug($term->slug . '-copy') ?: 'category-copy';
        $slug = $base;
        $i = 2;
        while (Term::withTrashed()->where('taxonomy', 'service_category')->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        $copy->slug = $slug;
        $copy->count = 0;
        $copy->save();

        if (method_exists($copy, 'copyCustomFieldsFrom')) {
            $copy->copyCustomFieldsFrom($term);
        }

        return back()->with('success', 'Service category duplicated.');
    }

    public function makeDefaultCategory(int $id)
    {
        \App\Support\DefaultCategoryResolver::set('service_category', $id);
        return back()->with('success', 'Default service category updated.');
    }

    public function restoreCategory(int $id)
    {
        $term = \App\Models\Term::onlyTrashed()->where('taxonomy', 'service_category')->findOrFail($id);
        $term->restore();
        return redirect()->route('admin.services.categories', ['status' => 'trash'])->with('success', 'Service category restored.');
    }

    public function forceDeleteCategory(int $id)
    {
        $term = \App\Models\Term::onlyTrashed()->where('taxonomy', 'service_category')->findOrFail($id);
        $term->forceDelete();
        return redirect()->route('admin.services.categories', ['status' => 'trash'])->with('success', 'Service category deleted permanently.');
    }

    public function edit(Service $service)
    {
        $allGroups = AcfFieldGroup::with(['fields.subFields'])->where('is_active', true)->orderBy('sort_order', 'asc')->get();
        $matchingGroups = $allGroups->filter(function ($group) use ($service) {
            return $group->matchesEntity($service, 'services');
        });

        $fieldValues = [];
        $records = $service->customFieldValues()->get();
        foreach ($records as $record) {
            $fieldValues[$record->field_name] = $record->formatted_value;
        }

        return view('admin.services.edit', compact('service', 'matchingGroups', 'fieldValues'));
    }

    public function update(Request $request, Service $service)
    {
        if ($request->has('slug')) {
            $rawSlug = trim((string) $request->input('slug', ''));
            $request->merge([
                'slug' => \Illuminate\Support\Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('title', '')),
            ]);
        }

        $validated = $request->validate([
            'slug' => \App\Support\ContentPermalink::slugRules($service),
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:100',
            'categories' => 'nullable|array|max:10',
            'categories.*' => 'required|string|max:100|distinct',
            'short_description' => 'nullable|string',
            'full_description' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'banner_image' => 'nullable|string|max:255',
            'gallery' => 'nullable|array|max:20',
            'gallery.*' => 'nullable|string|max:255',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string|max:255',
            'og_title' => 'nullable|string|max:255',
            'og_description' => 'nullable|string',
            'og_image' => 'nullable|string|max:255',
            'canonical_url' => 'nullable|string|max:255',
            'page_index' => 'nullable|boolean',
            'twitter_card' => 'sometimes|required|in:summary,summary_large_image',
            'twitter_title' => 'nullable|string|max:255',
            'twitter_description' => 'nullable|string',
            'twitter_image' => 'nullable|string|max:255',
            'status' => 'required|in:published,draft',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'acf' => 'nullable|array',
            'acf.*' => 'nullable',
            'acf.*.title' => 'nullable|string|max:255',
            'acf.*.url' => ['nullable', 'string', 'max:2048'],
            'acf.*.target' => 'nullable|string|max:20',
        ]);

        if ($request->has('gallery_present')) {
            $validated['gallery'] = array_values(array_filter($validated['gallery'] ?? []));
        }

        if (isset($validated['categories']) && !empty($validated['categories'])) {
            $validated['category'] = reset($validated['categories']);
        } elseif (isset($validated['category']) && $validated['category'] !== '') {
            $validated['categories'] = [$validated['category']];
        } else {
            $defaultCat = \App\Support\DefaultCategoryResolver::defaultSlug('service_category') ?? 'general';
            $validated['category'] = $defaultCat;
            $validated['categories'] = [$defaultCat];
        }
        $validated['is_trending'] = $request->boolean('is_trending');
        $service->update(\App\Support\ContentPermalink::preserveOriginal($service, $validated));

        if ($request->has('acf') || $request->has('acf_present')) {
            $service->sync_custom_fields($request->input('acf', []), $request->input('acf_present', []), 'services');
        }

        if ($request->input('submit_action') === 'save_close') {
            return redirect()->route('admin.services.index')->with('success', 'Service "' . $service->title . '" updated successfully.');
        }

        return redirect()->route('admin.services.edit', $service)->with('success', 'Service "' . $service->title . '" saved successfully.');
    }

    public function destroy(Service $service)
    {
        $service->delete(); // Soft delete
        return redirect()->route('admin.services.index')->with('success', 'Service "' . $service->title . '" moved to Trash.');
    }

    public function restore($id)
    {
        $service = Service::onlyTrashed()->findOrFail($id);
        $service->restore();
        $service->update(['status' => 'draft']);
        return redirect()->route('admin.services.index', ['status' => 'trash'])->with('success', 'Service "' . $service->title . '" restored as draft.');
    }

    public function forceDelete($id)
    {
        $service = Service::onlyTrashed()->findOrFail($id);
        $service->customFieldValues()->delete();
        $service->forceDelete(); // Permanently remove from database
        return redirect()->route('admin.services.index', ['status' => 'trash'])->with('success', 'Service "' . $service->title . '" permanently removed from database.');
    }

    public function emptyTrash()
    {
        $trashed = Service::onlyTrashed()->get();
        foreach ($trashed as $service) {
            $service->customFieldValues()->delete();
            $service->forceDelete();
        }
        return redirect()->route('admin.services.index')->with('success', 'Services trash emptied successfully.');
    }
}
