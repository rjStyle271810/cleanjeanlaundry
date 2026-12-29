<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfPostType;
use App\Models\AcfTaxonomy;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AcfTaxonomyController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        \App\Support\BuiltinAcfPostTypeSeeder::ensureSeeded();

        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $counts = [
            'all' => AcfTaxonomy::count(),
            'active' => AcfTaxonomy::where('is_active', true)->count(),
            'inactive' => AcfTaxonomy::where('is_active', false)->count(),
            'trash' => AcfTaxonomy::onlyTrashed()->count(),
        ];

        $query = AcfTaxonomy::query();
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
                    ->orWhere('taxonomy_key', 'like', "%{$search}%");
            });
        }

        $taxonomies = $query->orderBy('plural_label')->paginate(20)->withQueryString();

        return view('admin.acf.taxonomies.index', compact('taxonomies', 'counts', 'status', 'search'));
    }

    public function create(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxonomy = new AcfTaxonomy([
            'hierarchical' => true,
            'is_public' => true,
            'publicly_queryable' => true,
            'is_active' => true,
            'post_types' => [],
        ]);
        $postTypes = AcfPostType::where('is_active', true)->orderBy('plural_label')->get();

        return view('admin.acf.taxonomies.edit', compact('taxonomy', 'postTypes'));
    }

    public function store(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $this->validatePayload($request);
        $taxonomy = AcfTaxonomy::create($validated);
        $this->syncPostTypeLinks($taxonomy);

        return redirect()
            ->route('admin.acf.taxonomies.edit', $taxonomy)
            ->with('success', "Taxonomy \"{$taxonomy->plural_label}\" created.");
    }

    public function edit(Request $request, AcfTaxonomy $taxonomy)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $postTypes = AcfPostType::where('is_active', true)->orderBy('plural_label')->get();

        return view('admin.acf.taxonomies.edit', compact('taxonomy', 'postTypes'));
    }

    public function update(Request $request, AcfTaxonomy $taxonomy)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $this->validatePayload($request, $taxonomy);
        $taxonomy->update($validated);
        $this->syncPostTypeLinks($taxonomy);

        return redirect()
            ->route('admin.acf.taxonomies.edit', $taxonomy)
            ->with('success', "Taxonomy \"{$taxonomy->plural_label}\" saved.");
    }

    public function toggle(Request $request, AcfTaxonomy $taxonomy)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxonomy->update(['is_active' => !$taxonomy->is_active]);

        return back()->with('success', 'Taxonomy status updated.');
    }

    public function destroy(Request $request, AcfTaxonomy $taxonomy)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $taxonomy->delete();

        return redirect()->route('admin.acf.taxonomies.index')->with('success', 'Taxonomy moved to Trash.');
    }

    public function restore(Request $request, int $id)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        AcfTaxonomy::onlyTrashed()->findOrFail($id)->restore();

        return redirect()->route('admin.acf.taxonomies.index', ['status' => 'trash'])->with('success', 'Taxonomy restored.');
    }

    public function forceDelete(Request $request, int $id)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        AcfTaxonomy::onlyTrashed()->findOrFail($id)->forceDelete();

        return redirect()->route('admin.acf.taxonomies.index', ['status' => 'trash'])->with('success', 'Taxonomy deleted permanently.');
    }

    private function validatePayload(Request $request, ?AcfTaxonomy $existing = null): array
    {
        $rawKey = strtolower(trim((string) $request->input('taxonomy_key', '')));
        if ($rawKey === '') {
            $rawKey = (string) $request->input('singular_label', '');
        }
        $normalizedKey = substr(preg_replace('/[^a-z0-9_-]+/', '_', Str::slug($rawKey, '_')), 0, 32);
        $request->merge(['taxonomy_key' => $normalizedKey]);

        $rawBase = trim((string) $request->input('base_slug', ''), '/');
        if ($rawBase !== '') {
            $request->merge(['base_slug' => Str::slug($rawBase)]);
        }

        $validated = $request->validate([
            'plural_label' => 'required|string|max:120',
            'singular_label' => 'required|string|max:120',
            'taxonomy_key' => [
                'required',
                'string',
                'max:32',
                'regex:/^[a-z0-9][a-z0-9_-]*$/',
                Rule::unique('acf_taxonomies', 'taxonomy_key')->ignore($existing?->id),
            ],
            'description' => 'nullable|string|max:1000',
            'post_types' => 'nullable|array',
            'post_types.*' => 'string|max:32',
            'base_slug' => 'nullable|string|max:120',
        ]);

        return [
            'plural_label' => $validated['plural_label'],
            'singular_label' => $validated['singular_label'],
            'taxonomy_key' => $validated['taxonomy_key'],
            'description' => $validated['description'] ?? null,
            'post_types' => array_values(array_unique(array_filter((array) ($validated['post_types'] ?? [])))),
            'hierarchical' => $request->boolean('hierarchical', true),
            'is_public' => $request->boolean('is_public', true),
            'publicly_queryable' => $request->boolean('publicly_queryable', true),
            'base_slug' => ($validated['base_slug'] ?? '') !== '' ? $validated['base_slug'] : $validated['taxonomy_key'],
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function syncPostTypeLinks(AcfTaxonomy $taxonomy): void
    {
        $linkedPostTypes = array_values(array_filter((array) $taxonomy->post_types));
        $taxKey = $taxonomy->taxonomy_key;

        AcfPostType::all()->each(function (AcfPostType $pt) use ($linkedPostTypes, $taxKey) {
            $taxes = array_values(array_filter((array) $pt->taxonomies));
            $shouldLink = in_array($pt->post_type_key, $linkedPostTypes, true);
            $hasLink = in_array($taxKey, $taxes, true);

            if ($shouldLink && !$hasLink && $pt->publicly_queryable) {
                $taxes[] = $taxKey;
                $pt->update(['taxonomies' => array_values(array_unique($taxes))]);
                \App\Support\CustomPostTypeTableManager::ensureTable($pt);
            } elseif (!$shouldLink && $hasLink) {
                $pt->update(['taxonomies' => array_values(array_diff($taxes, [$taxKey]))]);
            }
        });
    }
}
