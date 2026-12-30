<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfFieldGroup;
use App\Models\AcfPostType;
use App\Models\AcfTaxonomy;
use App\Models\CustomPostEntry;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomPostController extends Controller
{
    private function resolvePostType(string $postTypeKey): AcfPostType
    {
        return AcfPostType::where('post_type_key', $postTypeKey)
            ->where('is_active', true)
            ->firstOrFail();
    }

    public function index(Request $request, string $postTypeKey)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $counts = [
            'all' => CustomPostEntry::queryForType($postType)->count(),
            'published' => CustomPostEntry::queryForType($postType)->where('status', 'published')->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))->count(),
            'scheduled' => CustomPostEntry::queryForType($postType)->where('status', 'published')->where('published_at', '>', now())->count(),
            'draft' => CustomPostEntry::queryForType($postType)->where('status', 'draft')->count(),
            'trash' => CustomPostEntry::queryForType($postType)->onlyTrashed()->count(),
        ];

        $query = CustomPostEntry::queryForType($postType);
        if ($status === 'trash') {
            $query->onlyTrashed();
        } elseif ($status === 'published') {
            $query->where('status', 'published')->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
        } elseif ($status === 'scheduled') {
            $query->where('status', 'published')->where('published_at', '>', now());
        } elseif ($status === 'draft') {
            $query->where('status', 'draft');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, "cpt_{$postTypeKey}", 20, 1, 200);
        $query->with('author');
        \App\Support\ModuleOrdering::applyAdminListSort($query, $request, "cpt_{$postTypeKey}", [
            'title' => 'title',
            'slug' => 'slug',
            'status' => 'status',
            'date' => 'created_at',
        ]);
        $entries = $query->paginate($perPage)->withQueryString();

        return view('admin.cpt.index', compact('postType', 'entries', 'counts', 'status', 'search'));
    }

    public function create(string $postTypeKey)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $entry = CustomPostEntry::forType($postType, [
            'status' => 'published',
            'sort_order' => 0,
        ]);

        return $this->editorView($postType, $entry);
    }

    public function store(Request $request, string $postTypeKey)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $validated = $this->validateEntry($request, $postType);
        $validated['author_id'] = $request->user()?->id;

        $entry = CustomPostEntry::forType($postType);
        $entry->fill($validated);
        $entry->save();

        if ($request->has('acf') || $request->has('acf_present')) {
            $entry->sync_custom_fields($request->input('acf', []), $request->input('acf_present', []), $postTypeKey);
        }

        return redirect()
            ->route('admin.cpt.edit', [$postTypeKey, $entry->id])
            ->with('success', "{$postType->singular_label} \"{$entry->title}\" created.");
    }

    public function edit(string $postTypeKey, int $id)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $entry = CustomPostEntry::queryForType($postType)->findOrFail($id);

        return $this->editorView($postType, $entry);
    }

    public function update(Request $request, string $postTypeKey, int $id)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $entry = CustomPostEntry::queryForType($postType)->findOrFail($id);
        $validated = $this->validateEntry($request, $postType, $entry);

        $entry->update($validated);

        if ($request->has('acf') || $request->has('acf_present')) {
            $entry->sync_custom_fields($request->input('acf', []), $request->input('acf_present', []), $postTypeKey);
        }

        return redirect()
            ->route('admin.cpt.edit', [$postTypeKey, $entry->id])
            ->with('success', "{$postType->singular_label} \"{$entry->title}\" saved.");
    }

    public function bulkAction(Request $request, string $postTypeKey)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $action = $request->input('bulk_action');
        $ids = array_filter(array_map('intval', (array) $request->input('ids', [])));
        if (empty($ids) || !in_array($action, ['publish', 'draft', 'trash', 'restore', 'force_delete'], true)) {
            return back()->with('error', 'Select at least one item and a valid bulk action.');
        }

        $query = CustomPostEntry::queryForType($postType)->whereIn('id', $ids);
        if (in_array($action, ['restore', 'force_delete'], true)) {
            $query->onlyTrashed();
        }
        $items = $query->get();
        foreach ($items as $item) {
            match ($action) {
                'publish' => $item->update(['status' => 'published']),
                'draft' => $item->update(['status' => 'draft']),
                'trash' => $item->delete(),
                'restore' => $item->restore(),
                'force_delete' => $item->forceDelete(),
            };
        }

        return back()->with('success', count($items) . ' item(s) updated.');
    }

    public function emptyTrash(string $postTypeKey)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $count = CustomPostEntry::queryForType($postType)->onlyTrashed()->forceDelete();

        return redirect()
            ->route('admin.cpt.index', [$postTypeKey, 'status' => 'trash'])
            ->with('success', "{$count} trashed item(s) permanently deleted.");
    }

    public function quickEdit(Request $request, string $postTypeKey, int $id)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $entry = CustomPostEntry::queryForType($postType)->findOrFail($id);
        $table = $postType->tableName();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:191',
                Rule::unique($table, 'slug')->ignore($entry->id),
            ],
            'status' => 'required|in:published,draft',
        ]);

        $validated['slug'] = Str::slug($validated['slug']) ?: $entry->slug;
        $entry->update($validated);

        return back()->with('success', "{$postType->singular_label} \"{$entry->title}\" updated.");
    }

    public function destroy(string $postTypeKey, int $id)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $entry = CustomPostEntry::queryForType($postType)->findOrFail($id);
        $entry->delete();

        return redirect()->route('admin.cpt.index', $postTypeKey)->with('success', "{$postType->singular_label} moved to Trash.");
    }

    public function restore(string $postTypeKey, int $id)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $entry = CustomPostEntry::queryForType($postType)->onlyTrashed()->findOrFail($id);
        $entry->restore();
        $entry->update(['status' => 'draft']);

        return redirect()->route('admin.cpt.index', [$postTypeKey, 'status' => 'trash'])->with('success', "{$postType->singular_label} restored as draft.");
    }

    public function forceDelete(string $postTypeKey, int $id)
    {
        $postType = $this->resolvePostType($postTypeKey);
        CustomPostEntry::queryForType($postType)->onlyTrashed()->findOrFail($id)->forceDelete();

        return redirect()->route('admin.cpt.index', [$postTypeKey, 'status' => 'trash'])->with('success', "{$postType->singular_label} deleted permanently.");
    }

    public function taxonomyIndex(Request $request, string $postTypeKey, string $taxonomyKey)
    {
        $postType = $this->resolvePostType($postTypeKey);
        $taxonomy = $this->linkedTaxonomy($postTypeKey, $taxonomyKey);
        $status = $request->query('status', 'all');
        $counts = [
            'all' => Term::where('taxonomy', $taxonomyKey)->count(),
            'trash' => Term::onlyTrashed()->where('taxonomy', $taxonomyKey)->count(),
        ];
        $terms = ($status === 'trash'
            ? Term::onlyTrashed()->where('taxonomy', $taxonomyKey)
            : Term::where('taxonomy', $taxonomyKey))
            ->orderBy('name')->get();

        $defaultCategoryId = $taxonomy->hierarchical
            ? \App\Support\DefaultCategoryResolver::defaultId($taxonomyKey)
            : null;

        return view('admin.cpt.taxonomy', compact('postType', 'taxonomy', 'terms', 'status', 'counts', 'defaultCategoryId'));
    }

    public function taxonomyStore(Request $request, string $postTypeKey, string $taxonomyKey)
    {
        $this->linkedTaxonomy($postTypeKey, $taxonomyKey);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => 'nullable|string|max:191',
            'parent_id' => ['nullable', 'integer', Rule::exists('terms', 'id')->where('taxonomy', $taxonomyKey)->whereNull('deleted_at')],
            'description' => 'nullable|string|max:1000',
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

        $base = Str::slug(($validated['slug'] ?? '') ?: $validated['name']) ?: 'term';
        $slug = $base;
        $i = 2;
        while (Term::where('taxonomy', $taxonomyKey)->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        Term::create([
            'taxonomy' => $taxonomyKey,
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
            'twitter_card' => $validated['twitter_card'] ?? 'summary_large_image',
            'twitter_title' => $validated['twitter_title'] ?? null,
            'twitter_description' => $validated['twitter_description'] ?? null,
            'twitter_image' => $validated['twitter_image'] ?? null,
            'page_index' => $validated['page_index'] ?? true,
        ]);

        return back()->with('success', 'Term added.');
    }

    public function taxonomyDestroy(string $postTypeKey, string $taxonomyKey, Term $term)
    {
        abort_unless($term->taxonomy === $taxonomyKey, 404);
        $tax = $this->linkedTaxonomy($postTypeKey, $taxonomyKey);
        if ($tax && $tax->hierarchical && \App\Support\DefaultCategoryResolver::isDefault($taxonomyKey, $term->id)) {
            return back()->with('error', 'The default category cannot be removed. Make another category default first.');
        }
        $term->delete();

        return back()->with('success', 'Term moved to Trash.');
    }

    public function taxonomyMakeDefault(string $postTypeKey, string $taxonomyKey, int $id)
    {
        abort_unless($this->linkedTaxonomy($postTypeKey, $taxonomyKey)->hierarchical, 404);
        Term::where('taxonomy', $taxonomyKey)->findOrFail($id);
        \App\Support\DefaultCategoryResolver::set($taxonomyKey, $id);
        return back()->with('success', 'Default category updated.');
    }

    public function taxonomyRestore(string $postTypeKey, string $taxonomyKey, int $id)
    {
        $this->linkedTaxonomy($postTypeKey, $taxonomyKey);
        $term = Term::onlyTrashed()->where('taxonomy', $taxonomyKey)->findOrFail($id);
        $term->restore();

        return redirect()->route('admin.cpt.taxonomy', [$postTypeKey, $taxonomyKey, 'status' => 'trash'])->with('success', 'Term restored.');
    }

    public function taxonomyForceDelete(string $postTypeKey, string $taxonomyKey, int $id)
    {
        $this->linkedTaxonomy($postTypeKey, $taxonomyKey);
        $term = Term::onlyTrashed()->where('taxonomy', $taxonomyKey)->findOrFail($id);
        $term->forceDelete();

        return redirect()->route('admin.cpt.taxonomy', [$postTypeKey, $taxonomyKey, 'status' => 'trash'])->with('success', 'Term deleted permanently.');
    }

    public function taxonomyUpdate(Request $request, string $postTypeKey, string $taxonomyKey, Term $term)
    {
        $this->linkedTaxonomy($postTypeKey, $taxonomyKey);
        abort_unless($term->taxonomy === $taxonomyKey, 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('terms')->where('taxonomy', $taxonomyKey)->ignore($term->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'meta_keywords' => ['nullable', 'string', 'max:255'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string'],
            'og_image' => ['nullable', 'string', 'max:255'],
            'canonical_url' => ['nullable', 'string', 'max:255'],
            'twitter_card' => ['sometimes', 'required', 'in:summary,summary_large_image'],
            'twitter_title' => ['nullable', 'string', 'max:255'],
            'twitter_description' => ['nullable', 'string'],
            'twitter_image' => ['nullable', 'string', 'max:255'],
            'page_index' => ['nullable', 'boolean'],
        ]);
        $term->update($data);

        return back()->with('success', 'Category updated.');
    }

    private function linkedTaxonomy(string $type, string $key): AcfTaxonomy
    {
        $taxonomy = $this->resolvePostType($type)->linkedTaxonomies()->firstWhere('taxonomy_key', $key);
        abort_unless($taxonomy && $taxonomy->is_active, 404);

        return $taxonomy;
    }

    private function editorView(AcfPostType $postType, CustomPostEntry $entry)
    {
        $taxonomies = $postType->linkedTaxonomies();
        $termsByTax = [];
        foreach ($taxonomies as $tax) {
            $termsByTax[$tax->taxonomy_key] = Term::where('taxonomy', $tax->taxonomy_key)->orderBy('name')->get();
        }

        $parents = $postType->hierarchical
            ? CustomPostEntry::queryForType($postType)
                ->when($entry->exists, fn ($q) => $q->where('id', '!=', $entry->id))
                ->orderBy('title')
                ->get(['id', 'title'])
            : collect();

        $matchingGroups = AcfFieldGroup::with(['fields.subFields.subFields', 'fields.subFields'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($group) => $group->matchesEntity($entry, $postType->post_type_key));

        $fieldValues = $entry->exists ? $entry->getAllCustomFields() : [];

        return view('admin.cpt.edit', compact('postType', 'entry', 'taxonomies', 'termsByTax', 'parents', 'matchingGroups', 'fieldValues'));
    }

    private function validateEntry(Request $request, AcfPostType $postType, ?CustomPostEntry $existing = null): array
    {
        $table = $postType->tableName();
        $rawSlug = trim((string) $request->input('slug', ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('title', '')) ?: 'item';
        $base = $slug;
        $i = 2;
        while (CustomPostEntry::queryForType($postType)
            ->withTrashed()
            ->where('slug', $slug)
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists()) {
            $slug = $base . '-' . $i++;
        }
        $request->merge(['slug' => $slug]);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:191',
                Rule::unique($table, 'slug')->ignore($existing?->id),
            ],
            'parent_id' => 'nullable|integer',
            'excerpt' => 'nullable|string|max:2000',
            'content' => 'nullable|string',
            'image' => 'nullable|string|max:255',
            'banner_image' => 'nullable|string|max:255',
            'mobile_image' => 'nullable|string|max:255',
            'categories' => 'nullable|array',
            'status' => 'required|in:published,draft',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'sort_order' => 'nullable|integer|min:0|max:99999',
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

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        // Auto-create any newly typed tag terms for non-hierarchical taxonomies
        if (!empty($validated['categories']) && is_array($validated['categories'])) {
            foreach ($validated['categories'] as $taxKey => $slugs) {
                $tax = AcfTaxonomy::where('taxonomy_key', $taxKey)->first();
                if ($tax && !$tax->hierarchical && is_array($slugs)) {
                    $normalized = [];
                    foreach ($slugs as $raw) {
                        $tSlug = Str::slug((string) $raw);
                        if ($tSlug === '') {
                            continue;
                        }
                        $normalized[] = $tSlug;
                        Term::firstOrCreate(
                            ['taxonomy' => $taxKey, 'slug' => $tSlug],
                            ['name' => Str::headline($tSlug)]
                        );
                    }
                    $validated['categories'][$taxKey] = array_values(array_unique($normalized));
                }
            }
        }

        // Auto-assign default category for hierarchical taxonomies if none chosen
        foreach ($postType->linkedTaxonomies() as $linkedTax) {
            if ($linkedTax->hierarchical && empty($validated['categories'][$linkedTax->taxonomy_key])) {
                $defSlug = \App\Support\DefaultCategoryResolver::defaultSlug($linkedTax->taxonomy_key);
                if ($defSlug) {
                    $validated['categories'][$linkedTax->taxonomy_key] = [$defSlug];
                }
            }
        }

        // Keep only columns that actually exist on this post type's dedicated table
        $columns = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($validated, $columns);
    }
}

