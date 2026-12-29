<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogCategoryController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                abort_unless(\App\Support\ContentPermalink::isBlogCategoryEnabled(), 404);
                return $next($request);
            },
        ];
    }
    public static function defaultSuggestions(): array
    {
        return [
            [
                'name' => 'Community Participation',
                'slug' => 'community-participation',
                'description' => 'Activities, social groups, and civic events fostering community connection.',
                'banner_image' => '/assets/hero.jpg',
                'thumbnail_image' => '/assets/hero.jpg',
            ],
            [
                'name' => 'Personal Care & Daily Living',
                'slug' => 'personal-care-daily-living',
                'description' => 'Practical daily routines, personal hygiene guidance, and domestic skill building.',
                'banner_image' => '/assets/about.jpg',
                'thumbnail_image' => '/assets/about.jpg',
            ],
            [
                'name' => 'Respite & Short-Term Accommodation',
                'slug' => 'respite-short-term',
                'description' => 'Flexible respite support and comfortable short-term accommodation options.',
                'banner_image' => '/assets/home.jpg',
                'thumbnail_image' => '/assets/home.jpg',
            ],
            [
                'name' => 'Support Coordination & NDIS',
                'slug' => 'support-coordination',
                'description' => 'Navigating NDIS plans, budgets, reviews, and connecting with trusted local providers.',
                'banner_image' => '/assets/hero.jpg',
                'thumbnail_image' => '/assets/hero.jpg',
            ],
            [
                'name' => 'Assistive Technology & Home Mobility',
                'slug' => 'assistive-technology',
                'description' => 'Everyday equipment, adaptive mobility aids, and smart home tools for greater independence.',
                'banner_image' => '/assets/about.jpg',
                'thumbnail_image' => '/assets/about.jpg',
            ],
        ];
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = $request->query('s');
        $counts = [
            'all' => BlogCategory::count(),
            'trash' => BlogCategory::onlyTrashed()->count(),
        ];
        $query = $status === 'trash'
            ? BlogCategory::onlyTrashed()->with('parent')
            : BlogCategory::query()->with('parent');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        \App\Support\ModuleOrdering::applyFrontendOrder($query, 'blog_categories');
        $categories = $query->get();
        $parentCategories = BlogCategory::whereNull('parent_id')->orderBy('name')->get();
        $suggestions = self::defaultSuggestions();
        $defaultCategoryId = \App\Support\DefaultCategoryResolver::defaultId('blog_category');

        return view('admin.blog.categories', compact('categories', 'parentCategories', 'suggestions', 'search', 'status', 'counts', 'defaultCategoryId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => 'nullable|string|max:191|unique:blog_categories,slug',
            'description' => 'nullable|string|max:2000',
            'parent_id' => 'nullable|exists:blog_categories,id',
            'banner_image' => 'nullable|string|max:255',
            'thumbnail_image' => 'nullable|string|max:255',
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

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['name']);
            $count = BlogCategory::where('slug', 'like', $validated['slug'] . '%')->count();
            if ($count > 0) {
                $validated['slug'] .= '-' . ($count + 1);
            }
        }

        $category = BlogCategory::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'category' => $category,
                'message' => 'Category created successfully.',
            ]);
        }

        return redirect()->route('admin.blog.categories')->with('success', 'Category "' . $category->name . '" created.');
    }

    public function edit(BlogCategory $category)
    {
        $parentCategories = BlogCategory::whereNull('parent_id')
            ->where('id', '!=', $category->id)
            ->orderBy('name')->get();
        $suggestions = self::defaultSuggestions();

        return view('admin.blog.categories-edit', compact('category', 'parentCategories', 'suggestions'));
    }

    public function update(Request $request, BlogCategory $category)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => ['required', 'string', 'max:191', Rule::unique('blog_categories', 'slug')->ignore($category->id)],
            'description' => 'nullable|string|max:2000',
            'parent_id' => ['nullable', 'exists:blog_categories,id', Rule::notIn([$category->id])],
            'banner_image' => 'nullable|string|max:255',
            'thumbnail_image' => 'nullable|string|max:255',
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

        $category->update($validated);

        return redirect()->route('admin.blog.categories')->with('success', 'Category "' . $category->name . '" updated.');
    }

    public function destroy(BlogCategory $category)
    {
        if (\App\Support\DefaultCategoryResolver::isDefault('blog_category', $category->id)) {
            return back()->with('error', 'The default category cannot be removed. Make another category default first.');
        }

        $name = $category->name;
        $category->delete();

        return redirect()->route('admin.blog.categories')->with('success', 'Category "' . $name . '" moved to Trash.');
    }

    public function duplicate(Request $request, BlogCategory $category)
    {
        abort_unless($request->user()?->canDuplicateModule('blog.categories'), 403);

        $copy = $category->replicate();
        $copy->name = $category->name . ' (Copy)';
        $base = \Illuminate\Support\Str::slug($category->slug . '-copy') ?: 'category-copy';
        $slug = $base;
        $i = 2;
        while (BlogCategory::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        $copy->slug = $slug;
        $copy->save();

        return back()->with('success', 'Blog category duplicated.');
    }

    public function makeDefault(int $id)
    {
        \App\Support\DefaultCategoryResolver::set('blog_category', $id);
        return back()->with('success', 'Default blog category updated.');
    }

    public function restore(int $id)
    {
        $cat = BlogCategory::onlyTrashed()->findOrFail($id);
        $cat->restore();

        return redirect()->route('admin.blog.categories', ['status' => 'trash'])->with('success', 'Category "' . $cat->name . '" restored.');
    }

    public function forceDelete(int $id)
    {
        $cat = BlogCategory::onlyTrashed()->findOrFail($id);
        $name = $cat->name;
        $cat->forceDelete();

        return redirect()->route('admin.blog.categories', ['status' => 'trash'])->with('success', 'Category "' . $name . '" deleted permanently.');
    }

    public function quickCreate(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'parent_id' => 'nullable|exists:blog_categories,id',
        ]);

        $slug = Str::slug($validated['name']);
        $existing = BlogCategory::where('slug', $slug)->first();
        if ($existing) {
            return response()->json([
                'success' => true,
                'category' => $existing,
                'created' => false,
            ]);
        }

        $category = BlogCategory::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'category' => $category,
            'created' => true,
        ]);
    }
}
