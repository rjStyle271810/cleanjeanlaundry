<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogTag;
use App\Models\SectionPost;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogTagController extends Controller implements \Illuminate\Routing\Controllers\HasMiddleware
{
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                abort_unless(\App\Support\ContentPermalink::isBlogTagEnabled(), 404);
                return $next($request);
            },
        ];
    }
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $search = $request->query('s');
        $counts = [
            'all' => BlogTag::count(),
            'trash' => BlogTag::onlyTrashed()->count(),
        ];
        $query = $status === 'trash' ? BlogTag::onlyTrashed() : BlogTag::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        \App\Support\ModuleOrdering::applyFrontendOrder($query, 'blog_tags');
        $tags = $query->paginate(25)->withQueryString();

        return view('admin.blog.tags', compact('tags', 'search', 'status', 'counts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => 'nullable|string|max:191|unique:blog_tags,slug',
            'description' => 'nullable|string|max:2000',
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
            $count = BlogTag::where('slug', 'like', $validated['slug'] . '%')->count();
            if ($count > 0) {
                $validated['slug'] .= '-' . ($count + 1);
            }
        }

        $tag = BlogTag::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'tag' => $tag,
                'message' => 'Tag created successfully.',
            ]);
        }

        return redirect()->route('admin.blog.tags')->with('success', 'Tag "' . $tag->name . '" created.');
    }

    public function edit(BlogTag $tag)
    {
        return view('admin.blog.tags-edit', compact('tag'));
    }

    public function update(Request $request, BlogTag $tag)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'slug' => ['required', 'string', 'max:191', Rule::unique('blog_tags', 'slug')->ignore($tag->id)],
            'description' => 'nullable|string|max:2000',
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

        $tag->update($validated);

        return redirect()->route('admin.blog.tags')->with('success', 'Tag "' . $tag->name . '" updated.');
    }

    public function destroy(BlogTag $tag)
    {
        $name = $tag->name;
        $tag->delete();

        return redirect()->route('admin.blog.tags')->with('success', 'Tag "' . $name . '" moved to Trash.');
    }

    public function restore(int $id)
    {
        $tag = BlogTag::onlyTrashed()->findOrFail($id);
        $tag->restore();

        return redirect()->route('admin.blog.tags', ['status' => 'trash'])->with('success', 'Tag "' . $tag->name . '" restored.');
    }

    public function forceDelete(int $id)
    {
        $tag = BlogTag::onlyTrashed()->findOrFail($id);
        $name = $tag->name;
        $tag->forceDelete();

        return redirect()->route('admin.blog.tags', ['status' => 'trash'])->with('success', 'Tag "' . $name . '" deleted permanently.');
    }

    public function popular()
    {
        $tags = BlogTag::all()->map(function ($tag) {
            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
                'count' => $tag->posts_count,
            ];
        })->sortByDesc('count')->values()->take(20);

        return response()->json($tags);
    }
}
