<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcfField;
use App\Models\AcfFieldGroup;
use App\Models\BlogCategory;
use App\Models\BlogTag;
use App\Models\SectionPost;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SectionPostController extends Controller
{
    public function index(Request $request)
    {
        $kind = $this->kind($request);
        $status = $request->query('status', 'all');
        $category = $request->query('category');
        $tag = $request->query('tag');
        $perPage = \App\Support\AdminScreenOptions::perPage($request, (string) $kind, 20, 1, 200);
        $postsQuery = SectionPost::where('kind', $kind)
            ->when($kind === 'blog' && $request->user()?->role === 'author', fn ($q) => $q->where('author_id', $request->user()->id))
            ->when($status === 'trash', fn ($query) => $query->onlyTrashed())
            ->when($status === 'scheduled', fn ($query) => $query->scheduled())
            ->when($status === 'published', fn ($query) => $query->where('status', 'published')->publicationDue())
            ->when($status === 'draft', fn ($query) => $query->where('status', 'draft'))
            ->when($kind === 'blog' && filled($category), fn ($query) => $query->whereJsonContains('categories', $category))
            ->when($kind === 'blog' && filled($tag), function ($query) use ($tag) {
                $query->where(function ($q) use ($tag) {
                    $q->whereJsonContains('tags', $tag)
                        ->orWhereJsonContains('tags', Str::headline($tag))
                        ->orWhereJsonContains('tags', strtolower($tag));
                });
            })
            ->with('author');
        \App\Support\ModuleOrdering::applyAdminListSort($postsQuery, $request, (string) $kind, [
            'title' => 'title',
            'date' => 'created_at',
        ]);
        $posts = $postsQuery->paginate($perPage)->withQueryString();

        $baseCountQuery = fn () => SectionPost::where('kind', $kind)
            ->when($kind === 'blog' && $request->user()?->role === 'author', fn ($q) => $q->where('author_id', $request->user()->id));
        $counts = [
            'all' => $baseCountQuery()->count(),
            'published' => $baseCountQuery()->where('status', 'published')->publicationDue()->count(),
            'scheduled' => $baseCountQuery()->scheduled()->count(),
            'draft' => $baseCountQuery()->where('status', 'draft')->count(),
            'trash' => $baseCountQuery()->onlyTrashed()->count(),
        ];

        return view('admin.section-posts.index', compact('kind', 'status', 'posts', 'category', 'tag', 'perPage', 'counts'));
    }

    public function create(Request $request)
    {
        $kind = $this->kind($request);
        $post = new SectionPost(['kind' => $kind]);
        $matchingGroups = $this->matchingFieldGroups($post, $kind);
        $fieldValues = [];
        $allCategories = BlogCategory::orderBy('name')->get();
        $mostUsedCategories = BlogCategory::all()->sortByDesc('posts_count')->values()->take(5);
        $popularTags = BlogTag::all()->sortByDesc('posts_count')->values()->take(15);

        return view('admin.section-posts.edit', compact('kind', 'post', 'matchingGroups', 'fieldValues', 'allCategories', 'mostUsedCategories', 'popularTags'));
    }

    public function store(Request $request)
    {
        $kind = $this->kind($request);
        $validated = $this->validated($request);
        $post = SectionPost::create($validated + ['kind' => $kind, 'author_id' => $request->user()->id]);
        $this->saveCustomFields($request, $post, $kind);

        if (!empty($validated['tags']) && is_array($validated['tags'])) {
            BlogTag::syncFromNames($validated['tags']);
        }

        return redirect()->route("admin.{$kind}.edit", $post)->with('success', 'Saved.');
    }

    public function edit(Request $request, int $id)
    {
        $kind = $this->kind($request);
        $post = SectionPost::where('kind', $kind)->findOrFail($id);
        $this->authorizeAuthorOwnership($request, $post, $kind);
        $matchingGroups = $this->matchingFieldGroups($post, $kind);
        $fieldValues = $post->customFieldValues()->get()->mapWithKeys(
            fn ($record) => [$record->field_name => $record->formatted_value]
        )->all();
        $allCategories = BlogCategory::orderBy('name')->get();
        $mostUsedCategories = BlogCategory::all()->sortByDesc('posts_count')->values()->take(5);
        $popularTags = BlogTag::all()->sortByDesc('posts_count')->values()->take(15);

        return view('admin.section-posts.edit', compact('kind', 'post', 'matchingGroups', 'fieldValues', 'allCategories', 'mostUsedCategories', 'popularTags'));
    }

    public function update(Request $request, int $id)
    {
        $kind = $this->kind($request);
        $post = SectionPost::where('kind', $kind)->findOrFail($id);
        $this->authorizeAuthorOwnership($request, $post, $kind);
        $validated = $this->validated($request, $id);
        $post->update($validated);
        $this->saveCustomFields($request, $post, $kind);

        if (!empty($validated['tags']) && is_array($validated['tags'])) {
            BlogTag::syncFromNames($validated['tags']);
        }

        return $request->input('submit_action') === 'save_back'
            ? redirect()->route("admin.{$kind}.index")->with('success', 'Updated.')
            : back()->with('success', 'Updated.');
    }

    private function matchingFieldGroups(SectionPost $post, string $kind)
    {
        return AcfFieldGroup::with(['fields.subFields'])->where('is_active', true)->orderBy('sort_order')
            ->get()->filter(fn (AcfFieldGroup $group) => $group->matchesEntity($post, $kind));
    }

    private function saveCustomFields(Request $request, SectionPost $post, string $kind): void
    {
        $groupIds = $this->matchingFieldGroups($post, $kind)->modelKeys();
        foreach ($request->input('acf', []) as $fieldName => $value) {
            $field = AcfField::whereIn('field_group_id', $groupIds)->where('name', $fieldName)->first();
            if ($field) {
                $post->update_field($fieldName, $value, $field->id);
            }
        }
    }

    public function destroy(Request $request, int $id)
    {
        $kind = $this->kind($request);
        $post = SectionPost::where('kind', $kind)->findOrFail($id);
        $this->authorizeAuthorOwnership($request, $post, $kind);
        $post->delete();

        return redirect()->route("admin.{$kind}.index")->with('success', 'Moved to Trash.');
    }

    public function restore(Request $request, int $id)
    {
        $kind = $this->kind($request);
        $post = SectionPost::where('kind', $kind)->onlyTrashed()->findOrFail($id);
        $this->authorizeAuthorOwnership($request, $post, $kind);
        $post->restore();
        $post->update(['status' => 'draft']);

        return back()->with('success', 'Restored as draft.');
    }

    public function forceDelete(Request $request, int $id)
    {
        $kind = $this->kind($request);
        $post = SectionPost::where('kind', $kind)->onlyTrashed()->findOrFail($id);
        $this->authorizeAuthorOwnership($request, $post, $kind);
        $post->customFieldValues()->delete();
        $post->forceDelete();

        return redirect()->route("admin.{$kind}.index", ['status' => 'trash'])->with('success', 'Permanently deleted.');
    }

    private function authorizeAuthorOwnership(Request $request, SectionPost $post, string $kind): void
    {
        if ($kind === 'blog' && $request->user()?->role === 'author') {
            abort_unless((int) $post->author_id === (int) $request->user()->id, 403);
        }
    }

    public function duplicate(Request $request, string $module, int $id)
    {
        abort_unless($request->user()?->canDuplicateModule($module), 403);

        $query = match ($module) {
            'pages' => \App\Models\Page::query(),
            'services' => \App\Models\Service::query(),
            'faqs' => \App\Models\Faq::query(),
            'banners', 'testimonials', 'blog' => SectionPost::where('kind', $module),
            default => abort(404),
        };
        $record = $query->findOrFail($id);
        $copy = $record->replicate();
        $table = $copy->getTable();
        $attrs = $record->getAttributes();

        if ($module === 'faqs') {
            $copy->question = ($record->question ?? 'FAQ') . ' (Copy)';
        } else {
            $copy->title = ($record->title ?? 'Untitled') . ' (Copy)';
        }

        if (array_key_exists('slug', $attrs)) {
            $base = \Illuminate\Support\Str::slug(($record->slug ?: 'item') . '-copy') ?: 'item-copy';
            $slug = $base;
            $i = 2;
            $slugQuery = fn (string $candidate) => tap($record->newQuery(), function ($q) use ($record, $module, $candidate) {
                if (in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($record), true)) {
                    $q->withTrashed();
                }
                if ($record instanceof SectionPost) {
                    $q->where('kind', $module);
                }
                $q->where('slug', $candidate);
            });
            while ($slugQuery($slug)->exists()) {
                $slug = "{$base}-{$i}";
                $i++;
            }
            $copy->slug = $slug;
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'original_slug')) {
            $copy->original_slug = $copy->slug ?? null;
        }
        $copy->status = 'draft';
        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'published_at')) {
            $copy->published_at = null;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'created_by')) {
            $copy->created_by = $request->user()->id;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'updated_by')) {
            $copy->updated_by = $request->user()->id;
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn($table, 'author_id')) {
            $copy->author_id = $request->user()->id;
        }
        $copy->save();

        if (method_exists($copy, 'copyCustomFieldsFrom')) {
            $copy->copyCustomFieldsFrom($record);
        }

        return back()->with('success', 'Duplicated as draft.');
    }

    public function quickEdit(Request $request, string $module, int $id)
    {
        $query = match ($module) {
            'pages' => \App\Models\Page::query(),
            'services' => \App\Models\Service::query(),
            'faqs' => \App\Models\Faq::query(),
            'banners', 'testimonials', 'blog' => SectionPost::where('kind', $module),
            default => abort(404),
        };
        $record = $query->findOrFail($id);
        $rules = [
            'title' => 'required|string|max:255',
            'status' => 'required|in:published,draft',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
        ];
        if ($module === 'blog') {
            $rules['slug'] = ['sometimes', 'required', 'max:191', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('section_posts', 'slug')->where('kind', 'blog')->ignore($record->id)];
        } elseif (in_array($module, ['pages', 'services'], true)) {
            $rules['slug'] = \App\Support\ContentPermalink::slugRules($record);
        }
        $validated = $request->validate($rules);
        $updates = [
            $module === 'faqs' ? 'question' : 'title' => $validated['title'],
            'status' => $validated['status'],
            ...array_intersect_key($validated, ['published_at' => true]),
        ];
        $updates += array_intersect_key($validated, ['slug' => true]);
        if (in_array($module, ['pages', 'services'], true)) {
            $updates = \App\Support\ContentPermalink::preserveOriginal($record, $updates);
        }
        $record->update($updates);

        return back()->with('success', 'Updated.');
    }

    public function bulkAction(Request $request, string $module)
    {
        $action = $request->input('bulk_action');
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        if (empty($ids) || !$action) {
            return back();
        }

        $query = match ($module) {
            'pages' => \App\Models\Page::query(),
            'services' => \App\Models\Service::query(),
            'faqs' => \App\Models\Faq::query(),
            'banners', 'testimonials', 'blog' => SectionPost::where('kind', $module),
            default => abort(404),
        };

        if ($action === 'publish') {
            $query->whereIn('id', $ids)->update(['status' => 'published']);
        } elseif ($action === 'draft') {
            $query->whereIn('id', $ids)->update(['status' => 'draft']);
        } elseif ($action === 'trash') {
            if ($module === 'pages') {
                $query->where('slug', '!=', 'home');
            }
            $query->whereIn('id', $ids)->get()->each->delete();
        } elseif ($action === 'restore') {
            (clone $query)->onlyTrashed()->whereIn('id', $ids)->restore();
            (clone $query)->whereIn('id', $ids)->update(['status' => 'draft']);
        } elseif ($action === 'force_delete') {
            if ($module === 'pages') {
                $query->where('slug', '!=', 'home');
            }
            $query->onlyTrashed()->whereIn('id', $ids)->get()->each->forceDelete();
        }

        return back()->with('success', 'Bulk action applied successfully.');
    }

    public function toggleTrending(Request $request, string $module, int $id)
    {
        $record = match ($module) {
            'services' => \App\Models\Service::findOrFail($id),
            'faqs' => \App\Models\Faq::findOrFail($id),
            'testimonials', 'blog' => SectionPost::where('kind', $module)->findOrFail($id),
            default => abort(404),
        };

        $record->is_trending = $request->has('is_trending')
            ? $request->boolean('is_trending')
            : !$record->is_trending;
        $record->save();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'is_trending' => (bool) $record->is_trending]);
        }

        return back()->with('success', 'Trending status updated.');
    }

    private function kind(Request $request): string
    {
        return explode('.', $request->route()->getName())[1];
    }

    private function validated(Request $request, ?int $id = null): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'eyebrow' => 'nullable|string|max:255',
            'content' => 'nullable|string|max:20000',
            'image' => 'nullable|string|max:255',
            'banner_image' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published',
            'published_at' => 'nullable|date_format:Y-m-d\TH:i',
            'sort_order' => 'required|integer|min:0|max:99999',
            'acf' => 'nullable|array',
            'acf.*.title' => 'nullable|string|max:100',
            'acf.*.url' => ['nullable', 'string', 'max:2048', 'regex:~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[a-zA-Z0-9_-]+|mailto:[^\s]+|tel:[+\d(). -]+)$~i'],
        ];
        if ($this->kind($request) === 'banners') {
            $rules += [
                'button_label' => 'nullable|string|max:100',
                'highlight_text' => 'nullable|string|max:191',
                'mobile_image' => 'nullable|string|max:191',
                'caption' => 'nullable|string|max:191',
                'secondary_label' => 'nullable|string|max:100',
                'secondary_url' => ['nullable', 'string', 'max:191', 'regex:~^(?:https?://[^\s]+|/(?![/\x5c])[^\s]*|#[a-zA-Z0-9_-]+)$~i'],
                'button_url' => ['nullable', 'string', 'max:255', 'regex:~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[a-zA-Z0-9_-]+)$~i'],
            ];
        }

        if ($this->kind($request) === 'blog') {
            if ($request->has('slug')) {
                $rawSlug = trim((string) $request->input('slug', ''));
                $request->merge([
                    'slug' => \Illuminate\Support\Str::slug($rawSlug !== '' ? $rawSlug : (string) $request->input('title', '')),
                ]);
            }

            $unique = Rule::unique('section_posts', 'slug')->where('kind', 'blog');
            if ($id !== null) {
                $unique->ignore($id);
            }
            $rules += [
                'slug' => ['required', 'max:191', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $unique],
                'excerpt' => 'nullable|string|max:1000',
                'meta_title' => 'nullable|string|max:255',
                'meta_description' => 'nullable|string|max:1000',
                'meta_keywords' => 'nullable|string|max:255',
                'canonical_url' => 'nullable|string|max:255',
                'og_title' => 'nullable|string|max:255',
                'og_description' => 'nullable|string|max:1000',
                'og_image' => 'nullable|string|max:500',
                'twitter_card' => 'nullable|string|max:50',
                'twitter_title' => 'nullable|string|max:255',
                'twitter_description' => 'nullable|string|max:1000',
                'twitter_image' => 'nullable|string|max:500',
                'page_index' => 'nullable|boolean',
                'categories' => 'nullable|array|max:20',
                'categories.*' => ['required', 'string', 'distinct'],
                'tags' => 'nullable|string|max:1000',
            ];
        }

        $validated = $request->validate($rules);
        if ($this->kind($request) === 'blog' && empty($validated['categories'])) {
            $defaultCatSlug = \App\Support\DefaultCategoryResolver::defaultSlug('blog_category');
            if ($defaultCatSlug) {
                $validated['categories'] = [$defaultCatSlug];
            }
        }
        $validated['is_trending'] = $request->boolean('is_trending');
        if (array_key_exists('tags', $validated)) {
            $validated['tags'] = array_values(array_unique(array_filter(array_map('trim', explode(',', $validated['tags'] ?? '')))));
        }

        return $validated;
    }

    public function reorder(Request $request, string $module)
    {
        if (!\App\Support\ModuleOrdering::isReorderEnabledForTarget($module)) {
            return response()->json(['message' => 'Drag reorder is disabled for this module.'], 403);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'required|integer',
        ]);

        \App\Support\ModuleOrdering::reorder($module, $validated['ids']);

        return response()->json(['ok' => true]);
    }
}
