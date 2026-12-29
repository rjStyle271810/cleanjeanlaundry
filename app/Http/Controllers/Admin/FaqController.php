<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfFieldGroup;
use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $counts = [
            'all' => Faq::withoutTrashed()->count(),
            'published' => Faq::withoutTrashed()->where('status', 'published')->publicationDue()->count(),
            'draft' => Faq::withoutTrashed()->where('status', 'draft')->count(),
            'trash' => Faq::onlyTrashed()->count(),
        ];

        $query = Faq::query();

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
            \App\Support\ModuleOrdering::applyAdminListSort($query, $request, 'faqs', [
                'title' => 'question',
                'date' => 'created_at',
            ]);
        }

        $perPage = \App\Support\AdminScreenOptions::perPage($request, 'faqs', 20, 1, 200);
        $faqs = $query->with('author')->paginate($perPage)->withQueryString();

        return view('admin.faqs.index', compact('faqs', 'counts', 'status', 'perPage'));
    }

    public function create()
    {
        $faq = new Faq();
        $matchingGroups = AcfFieldGroup::with(['fields.subFields'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($g) => $g->matchesEntity(new Faq(), 'faqs'));
        $fieldValues = [];

        return view('admin.faqs.create', compact('faq', 'matchingGroups', 'fieldValues'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'category' => 'sometimes|required|string|max:100',
            'categories' => 'sometimes|required|array|min:1|max:10',
            'categories.*' => 'required|string|max:100|distinct',
            'sort_order' => 'nullable|integer',
            'status' => 'required|in:published,draft',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'acf' => 'nullable|array',
            'acf.*' => 'nullable',
            'acf_present' => 'nullable|array',
        ]);

        if (isset($validated['categories'])) {
            $validated['category'] = reset($validated['categories']);
        } elseif (isset($validated['category'])) {
            $validated['categories'] = [$validated['category']];
        }
        $validated['is_trending'] = $request->boolean('is_trending');
        $faq = Faq::create($validated + ['author_id' => $request->user()->id, 'category' => 'general']);

        if ($request->has('acf') || $request->has('acf_present')) {
            $faq->sync_custom_fields($request->input('acf', []), $request->input('acf_present', []), 'faqs');
        }

        if ($request->input('submit_action') === 'save_close') {
            return redirect()->route('admin.faqs.index')->with('success', 'FAQ item created successfully.');
        }

        return redirect()->route('admin.faqs.edit', $faq)->with('success', 'FAQ item created successfully.');
    }

    public function edit(Faq $faq)
    {
        $matchingGroups = AcfFieldGroup::with(['fields.subFields'])
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($g) => $g->matchesEntity($faq, 'faqs'));
        $fieldValues = $faq->customFieldValues()->get()->mapWithKeys(fn ($r) => [$r->field_name => $r->formatted_value])->all();

        return view('admin.faqs.edit', compact('faq', 'matchingGroups', 'fieldValues'));
    }

    public function update(Request $request, Faq $faq)
    {
        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'category' => 'sometimes|required|string|max:100',
            'categories' => 'sometimes|required|array|min:1|max:10',
            'categories.*' => 'required|string|max:100|distinct',
            'sort_order' => 'nullable|integer',
            'status' => 'required|in:published,draft',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'acf' => 'nullable|array',
            'acf.*' => 'nullable',
            'acf_present' => 'nullable|array',
        ]);

        if (isset($validated['categories'])) {
            $validated['category'] = reset($validated['categories']);
        } elseif (isset($validated['category'])) {
            $validated['categories'] = [$validated['category']];
        }
        $validated['is_trending'] = $request->boolean('is_trending');
        $faq->update($validated);

        if ($request->has('acf') || $request->has('acf_present')) {
            $faq->sync_custom_fields($request->input('acf', []), $request->input('acf_present', []), 'faqs');
        }

        if ($request->input('submit_action') === 'save_close') {
            return redirect()->route('admin.faqs.index')->with('success', 'FAQ item updated successfully.');
        }

        return redirect()->route('admin.faqs.edit', $faq)->with('success', 'FAQ item saved successfully.');
    }

    public function destroy(Faq $faq)
    {
        $faq->delete(); // Soft delete
        return redirect()->route('admin.faqs.index')->with('success', 'FAQ item moved to Trash.');
    }

    public function restore($id)
    {
        $faq = Faq::onlyTrashed()->findOrFail($id);
        $faq->restore();
        $faq->update(['status' => 'draft']);
        return redirect()->route('admin.faqs.index', ['status' => 'trash'])->with('success', 'FAQ item restored as draft.');
    }

    public function forceDelete($id)
    {
        $faq = Faq::onlyTrashed()->findOrFail($id);
        $faq->forceDelete(); // Permanently remove from database
        return redirect()->route('admin.faqs.index', ['status' => 'trash'])->with('success', 'FAQ item permanently removed from database.');
    }

    public function emptyTrash()
    {
        $trashed = Faq::onlyTrashed()->get();
        foreach ($trashed as $faq) {
            $faq->forceDelete();
        }
        return redirect()->route('admin.faqs.index')->with('success', 'FAQs trash emptied successfully.');
    }

    public function categories(Request $request)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        $status = $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));
        $counts = [
            'all' => \App\Models\FaqCategory::count(),
            'trash' => \App\Models\FaqCategory::onlyTrashed()->count(),
        ];
        $faqCatQuery = ($status === 'trash'
            ? \App\Models\FaqCategory::onlyTrashed()
            : \App\Models\FaqCategory::query())
            ->with('parent')
            ->withCount('faqs');
        if ($search !== '') {
            $faqCatQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }
        \App\Support\ModuleOrdering::applyFrontendOrder($faqCatQuery, 'faq_categories');
        $categories = $faqCatQuery->get();
        $defaultCategoryId = \App\Support\DefaultCategoryResolver::defaultId('faq_category');
        return view('admin.faqs.categories', compact('categories', 'status', 'counts', 'defaultCategoryId', 'search'));
    }

    public function storeCategory(Request $request)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:faq_categories,id'],
            'description' => ['nullable', 'string'],
        ]);

        $base = \Illuminate\Support\Str::slug($validated['slug'] ?: $validated['name']) ?: 'faq-category';
        $slug = $base;
        $i = 2;
        while (\App\Models\FaqCategory::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        \App\Models\FaqCategory::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'parent_id' => $validated['parent_id'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.faqs.categories')->with('success', "FAQ Category \"{$validated['name']}\" added.");
    }

    public function destroyCategory(int $id)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        if (\App\Support\DefaultCategoryResolver::isDefault('faq_category', $id)) {
            return back()->with('error', 'The default FAQ category cannot be removed. Make another category default first.');
        }
        $cat = \App\Models\FaqCategory::findOrFail($id);
        $name = $cat->name;
        $cat->delete();
        return redirect()->route('admin.faqs.categories')->with('success', "FAQ Category \"{$name}\" moved to Trash.");
    }

    public function duplicateCategory(Request $request, int $id)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        abort_unless($request->user()?->canDuplicateModule('faqs.categories'), 403);

        $cat = \App\Models\FaqCategory::findOrFail($id);
        $copy = $cat->replicate();
        $copy->name = $cat->name . ' (Copy)';
        $base = \Illuminate\Support\Str::slug($cat->slug . '-copy') ?: 'category-copy';
        $slug = $base;
        $i = 2;
        while (\App\Models\FaqCategory::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        $copy->slug = $slug;
        $copy->save();

        return back()->with('success', 'FAQ category duplicated.');
    }

    public function makeDefaultCategory(int $id)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        \App\Support\DefaultCategoryResolver::set('faq_category', $id);
        return back()->with('success', 'Default FAQ category updated.');
    }

    public function restoreCategory(int $id)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        $cat = \App\Models\FaqCategory::onlyTrashed()->findOrFail($id);
        $cat->restore();
        return redirect()->route('admin.faqs.categories', ['status' => 'trash'])->with('success', "FAQ Category \"{$cat->name}\" restored.");
    }

    public function forceDeleteCategory(int $id)
    {
        abort_unless(\App\Support\ContentPermalink::isFaqCategoryEnabled(), 404);
        $cat = \App\Models\FaqCategory::onlyTrashed()->findOrFail($id);
        $name = $cat->name;
        $cat->forceDelete();
        return redirect()->route('admin.faqs.categories', ['status' => 'trash'])->with('success', "FAQ Category \"{$name}\" deleted permanently.");
    }
}
