<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SectionPost;
use App\Models\Service;
use App\Support\ContentPermalink;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RedirectController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('s', ''));
        $query = Redirect::orderBy('sort_order')->orderBy('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('source_path', 'like', "%{$search}%")
                  ->orWhere('target_url', 'like', "%{$search}%");
            });
        }

        $redirects = $query->get();
        $siteLinks = $this->collectSiteLinks();

        return view('admin.redirects.index', compact('redirects', 'siteLinks', 'search'));
    }

    public function store(Request $request)
    {
        $sourcePath = Redirect::normalizeSourcePath((string) $request->input('source_path', ''));
        $targetUrl = Redirect::normalizeTargetUrl((string) $request->input('target_url', ''));

        $request->merge([
            'normalized_source_path' => $sourcePath,
            'normalized_target_url' => $targetUrl,
        ]);

        $validated = $request->validate([
            'normalized_source_path' => [
                'required',
                'string',
                'max:255',
                'not_in:/,/admin',
                Rule::unique('redirects', 'source_path'),
            ],
            'normalized_target_url' => ['required', 'string', 'max:500'],
            'status_code' => ['required', 'in:301,302'],
        ], [
            'normalized_source_path.unique' => 'A redirect for this source path already exists.',
            'normalized_source_path.not_in' => 'You cannot redirect the homepage or /admin.',
        ]);

        if (str_starts_with($sourcePath, '/admin/')) {
            return back()->withErrors(['source_path' => 'Admin paths cannot be redirected.'])->withInput();
        }

        if ($sourcePath === strtolower($targetUrl)) {
            return back()->withErrors(['target_url' => 'Target URL cannot be the same as the source path.'])->withInput();
        }

        $maxOrder = (int) Redirect::max('sort_order');

        Redirect::create([
            'source_path' => $validated['normalized_source_path'],
            'target_url' => $validated['normalized_target_url'],
            'status_code' => (int) $validated['status_code'],
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $maxOrder + 1,
        ]);

        return redirect()->route('admin.redirects.index')->with('success', "Redirect {$sourcePath} added.");
    }

    public function update(Request $request, Redirect $redirect)
    {
        $sourcePath = Redirect::normalizeSourcePath((string) $request->input('source_path', ''));
        $targetUrl = Redirect::normalizeTargetUrl((string) $request->input('target_url', ''));

        $request->merge([
            'normalized_source_path' => $sourcePath,
            'normalized_target_url' => $targetUrl,
        ]);

        $validated = $request->validate([
            'normalized_source_path' => [
                'required',
                'string',
                'max:255',
                'not_in:/,/admin',
                Rule::unique('redirects', 'source_path')->ignore($redirect->id),
            ],
            'normalized_target_url' => ['required', 'string', 'max:500'],
            'status_code' => ['required', 'in:301,302'],
        ]);

        if (str_starts_with($sourcePath, '/admin/')) {
            return back()->withErrors(['source_path' => 'Admin paths cannot be redirected.']);
        }

        if ($sourcePath === strtolower($targetUrl)) {
            return back()->withErrors(['target_url' => 'Target URL cannot be the same as the source path.']);
        }

        $redirect->update([
            'source_path' => $validated['normalized_source_path'],
            'target_url' => $validated['normalized_target_url'],
            'status_code' => (int) $validated['status_code'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.redirects.index')->with('success', "Redirect {$sourcePath} updated.");
    }

    public function toggleStatus(Redirect $redirect)
    {
        $redirect->update(['is_active' => !$redirect->is_active]);

        return redirect()->route('admin.redirects.index')->with('success', 'Redirect status updated.');
    }

    public function reorder(Request $request)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('order', []))));
        foreach ($ids as $index => $id) {
            Redirect::where('id', $id)->update(['sort_order' => $index + 1]);
        }

        return response()->json(['success' => true]);
    }

    public function destroy(Redirect $redirect)
    {
        $source = $redirect->source_path;
        $redirect->delete();

        return redirect()->route('admin.redirects.index')->with('success', "Redirect {$source} deleted.");
    }

    private function collectSiteLinks(): array
    {
        $groups = [];
        $toPath = fn (string $url): string => '/' . ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        if (ContentPermalink::isModuleEnabled('pages')) {
            $pages = [];
            foreach (Page::published()->orderBy('title')->get() as $page) {
                $pages[] = [
                    'title' => $page->title,
                    'path' => $page->slug === 'home' ? '/' : $toPath(ContentPermalink::url($page)),
                ];
            }
            if (!empty($pages)) {
                $groups['Pages'] = $pages;
            }
        }

        if (ContentPermalink::isModuleEnabled('services')) {
            $services = [];
            foreach (Service::published()->orderBy('title')->get() as $service) {
                $services[] = ['title' => $service->title, 'path' => $toPath(ContentPermalink::url($service))];
            }
            if (!empty($services)) {
                $groups['Services'] = $services;
            }
        }

        if (ContentPermalink::isModuleEnabled('blog')) {
            $blogs = [];
            foreach (SectionPost::published('blog')->orderBy('title')->limit(50)->get() as $post) {
                $blogs[] = ['title' => $post->title, 'path' => $toPath(ContentPermalink::blogUrl($post))];
            }
            if (!empty($blogs)) {
                $groups['Blog'] = $blogs;
            }
        }


        return $groups;
    }
}

