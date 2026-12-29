<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Page;
use App\Models\Service;
use App\Models\SectionPost;
use App\Models\Setting;
use App\Support\ContentPermalink;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    public function getCommonData()
    {
        return Setting::publicSettings() + [
            'sections' => Setting::where('group', 'shared_sections')->pluck('value', 'key'),
        ];
    }

    public function home()
    {
        $data = $this->getCommonData();
        $page = Page::published()->where('slug', 'home')->first();
        $services = Service::published()->where('is_trending', true)->get();
        $banners = SectionPost::published('banners')->get();
        $bannerImages = \App\Models\Media::whereIn('path', $banners->pluck('image')->filter()->unique())->get()->keyBy('path');
        $testimonials = SectionPost::published('testimonials')->where('is_trending', true)->get();
        $faqs = Faq::published()->where('is_trending', true)->take(5)->get();

        return view('frontend.home', compact('data', 'page', 'services', 'banners', 'bannerImages', 'testimonials', 'faqs'));
    }

    public function about()
    {
        abort_unless(ContentPermalink::isModuleEnabled('pages'), 404);
        $data = $this->getCommonData();
        $page = Page::where('original_slug', 'about')->first() ?? Page::where('slug', 'about')->first();
        abort_if(!$page || !$page->isPubliclyAvailable(), 404);
        if ($page->slug !== 'about') {
            return redirect()->to(ContentPermalink::url($page), 301);
        }
        return view('frontend.about', compact('data', 'page'));
    }

    public function accommodation()
    {
        abort_unless(ContentPermalink::isModuleEnabled('services'), 404);
        abort_if(ContentPermalink::usesCategory('services'), 404);
        $data = $this->getCommonData();
        $service = Service::where('original_slug', 'accommodation-support')->first() ?? Service::where('slug', 'accommodation-support')->first();
        abort_if(!$service || !$service->isPubliclyAvailable(), 404);
        if ($service->slug !== 'accommodation-support') {
            return redirect()->to(ContentPermalink::url($service), 301);
        }
        return view('frontend.accommodation', compact('data', 'service'));
    }

    public function cleaning()
    {
        abort_unless(ContentPermalink::isModuleEnabled('services'), 404);
        abort_if(ContentPermalink::usesCategory('services'), 404);
        $data = $this->getCommonData();
        $service = Service::where('original_slug', 'cleaning-services')->first() ?? Service::where('slug', 'cleaning-services')->first();
        abort_if(!$service || !$service->isPubliclyAvailable(), 404);
        if ($service->slug !== 'cleaning-services') {
            return redirect()->to(ContentPermalink::url($service), 301);
        }
        return view('frontend.cleaning', compact('data', 'service'));
    }

    public function approach()
    {
        abort_unless(ContentPermalink::isModuleEnabled('pages'), 404);
        $data = $this->getCommonData();
        $page = Page::where('original_slug', 'our-approach')->first() ?? Page::where('slug', 'our-approach')->first();
        abort_if(!$page || !$page->isPubliclyAvailable(), 404);
        if ($page->slug !== 'our-approach') {
            return redirect()->to(ContentPermalink::url($page), 301);
        }
        return view('frontend.approach', compact('data', 'page'));
    }

    public function faqs()
    {
        abort_unless(ContentPermalink::isModuleEnabled('faqs'), 404);
        $data = $this->getCommonData();
        $faqs = Faq::published()->get();
        $page = Page::where('original_slug', 'faqs')->first() ?? Page::where('slug', 'faqs')->first();
        abort_if($page && !$page->isPubliclyAvailable(), 404);
        if ($page && $page->slug !== 'faqs') {
            return redirect()->to(ContentPermalink::url($page), 301);
        }
        return view('frontend.faqs', compact('data', 'faqs', 'page'));
    }

    public function contact()
    {
        abort_unless(ContentPermalink::isModuleEnabled('pages'), 404);
        $data = $this->getCommonData();
        $page = Page::where('original_slug', 'contact')->first() ?? Page::where('slug', 'contact')->first();
        abort_if(!$page || !$page->isPubliclyAvailable(), 404);
        if ($page->slug !== 'contact') {
            return redirect()->to(ContentPermalink::url($page), 301);
        }
        return view('frontend.contact', compact('data', 'page'));
    }

    public function privacy()
    {
        abort_unless(ContentPermalink::isModuleEnabled('pages'), 404);
        $data = $this->getCommonData();
        $page = Page::where('original_slug', 'privacy')->first() ?? Page::where('slug', 'privacy')->first();
        abort_if(!$page || !$page->isPubliclyAvailable(), 404);
        if ($page->slug !== 'privacy') {
            return redirect()->to(ContentPermalink::url($page), 301);
        }
        return view('frontend.privacy', compact('data', 'page'));
    }

    public function customPage(string $slug)
    {
        abort_unless(ContentPermalink::isModuleEnabled('pages'), 404);
        $page = Page::published()->where('slug', $slug)->first();
        if (!$page) {
            $page = Page::published()->where('original_slug', $slug)->firstOrFail();

            return redirect()->to(ContentPermalink::url($page), 301);
        }
        $data = $this->getCommonData();

        if ($page->original_slug) {
            $template = match ($page->original_slug) {
                'about' => 'about', 'our-approach' => 'approach', 'privacy' => 'privacy',
                'contact' => 'contact', 'faqs' => 'faqs', default => null,
            };
            if ($template) {
                $faqs = $template === 'faqs' ? Faq::published()->get() : collect();

                return view('frontend.'.$template, compact('data', 'page', 'faqs'));
            }
        }

        return view('frontend.custom-content', ['record' => $page, 'page' => $page, 'data' => $data]);
    }

    public function customPostShow(string $base, string $p1, ?string $p2 = null, ?string $p3 = null)
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('acf_post_types')) {
            abort(404);
        }

        $postType = \App\Models\AcfPostType::where('is_active', true)
            ->where('publicly_queryable', true)
            ->get()
            ->first(fn ($pt) => $pt->effectiveBaseSlug() === $base);

        abort_unless($postType, 404);

        $segments = array_values(array_filter([$p1, $p2, $p3], fn ($s) => $s !== null && $s !== ''));
        $postSlug = end($segments);

        if ($postType->url_mode === 'post_only' && count($segments) !== 1) {
            abort(404);
        } elseif ($postType->url_mode === 'cat_post' && count($segments) !== 2) {
            abort(404);
        } elseif ($postType->url_mode === 'cat_subcat_post' && !in_array(count($segments), [2, 3], true)) {
            abort(404);
        }

        $entry = \App\Models\CustomPostEntry::queryForType($postType)
            ->published()
            ->where('slug', $postSlug)
            ->firstOrFail();

        $data = $this->getCommonData();

        return view('frontend.custom-content', ['record' => $entry, 'page' => $entry, 'data' => $data]);
    }

    public function customService(string $slug)
    {
        abort_unless(ContentPermalink::isModuleEnabled('services'), 404);
        $service = Service::published()->where('slug', $slug)->first();
        if (!$service) {
            $service = Service::published()->where('original_slug', $slug)->firstOrFail();

            return redirect()->to(ContentPermalink::url($service), 301);
        }
        $data = $this->getCommonData();

        $template = match ($service->original_slug) {
            'accommodation-support' => 'accommodation', 'cleaning-services' => 'cleaning', default => null,
        };
        if ($template) {
            return view('frontend.'.$template, compact('data', 'service'));
        }

        return view('frontend.custom-content', ['record' => $service, 'service' => $service, 'data' => $data]);
    }

    public function services(Request $request, ?\App\Models\Term $activeCategory = null)
    {
        abort_unless(ContentPermalink::isModuleEnabled('services'), 404);
        $query = Service::published();
        $services = $query->get();

        if ($activeCategory) {
            $services = $services->filter(fn ($s) => $this->recordBelongsToCategory($s, $activeCategory, true))->values();
        }

        $data = $this->getCommonData();

        return view('frontend.services', compact('data', 'services', 'activeCategory'));
    }

    public function resolveServicePath(Request $request, string $path)
    {
        abort_unless(ContentPermalink::isModuleEnabled('services'), 404);
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        abort_if(empty($segments), 404);

        $urlMode = ContentPermalink::urlMode('services');

        if ($urlMode === 'post_only') {
            abort_if(count($segments) > 1, 404);
            return $this->customService($segments[0]);
        }

        // 1. Check if full path is a category / subcategory archive
        if ($categoryTerm = $this->resolveCategoryChain($segments, 'service_category')) {
            abort_if($urlMode === 'cat_post' && count($segments) > 1, 404);
            return $this->services($request, $categoryTerm);
        }

        // 2. Otherwise must be <cat>[/<subcat>...]/<post-slug>
        abort_if(count($segments) < 2, 404);
        abort_if($urlMode === 'cat_post' && count($segments) > 2, 404);
        $postSlug = array_pop($segments);
        $leafCategory = $this->resolveCategoryChain($segments, 'service_category');
        abort_if(!$leafCategory, 404);

        $service = Service::published()->where('slug', $postSlug)->first()
            ?? Service::published()->where('original_slug', $postSlug)->first();
        abort_if(!$service || !$this->recordBelongsToCategory($service, $leafCategory, false), 404);

        $data = $this->getCommonData();
        $template = match ($service->original_slug) {
            'accommodation-support' => 'accommodation',
            'cleaning-services' => 'cleaning',
            default => null,
        };
        if ($template) {
            return view('frontend.' . $template, compact('data', 'service'));
        }

        return view('frontend.custom-content', ['record' => $service, 'service' => $service, 'data' => $data]);
    }

    public function resolveBlogPath(Request $request, string $path)
    {
        abort_unless(ContentPermalink::isModuleEnabled('blog'), 404);
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        abort_if(empty($segments), 404);

        $urlMode = ContentPermalink::urlMode('blog');

        if ($urlMode === 'post_only') {
            abort_if(count($segments) > 1, 404);
            return $this->article($segments[0]);
        }

        // 1. Check if full path is a blog category / subcategory archive
        if ($categoryTerm = $this->resolveCategoryChain($segments, 'blog_category')) {
            abort_if($urlMode === 'cat_post' && count($segments) > 1, 404);
            $categories = \App\Models\BlogCategory::listForOptions();
            $category = $categoryTerm->slug;
            $articles = SectionPost::published('blog')->get()
                ->filter(fn ($a) => $this->recordBelongsToCategory($a, $categoryTerm, true))
                ->values();
            $perPage = 12;
            $page = max(1, (int) $request->query('page', 1));
            $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
                $articles->forPage($page, $perPage),
                $articles->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()]
            );
            $data = $this->getCommonData();

            return view('frontend.blog', ['data' => $data, 'articles' => $paginated, 'categories' => $categories, 'category' => $category]);
        }

        // 2. Otherwise must be <cat>[/<subcat>...]/<article-slug>
        abort_if(count($segments) < 2, 404);
        abort_if($urlMode === 'cat_post' && count($segments) > 2, 404);
        $postSlug = array_pop($segments);
        $leafCategory = $this->resolveCategoryChain($segments, 'blog_category');
        abort_if(!$leafCategory, 404);

        $article = SectionPost::published('blog')->where('slug', $postSlug)->first();
        abort_if(!$article || !$this->recordBelongsToCategory($article, $leafCategory, false), 404);

        $data = $this->getCommonData();

        return view('frontend.article', compact('data', 'article'));
    }

    private function resolveCategoryChain(array $segments, string $taxonomy): ?\App\Models\Term
    {
        $parentId = null;
        $current = null;

        foreach ($segments as $seg) {
            $query = \App\Models\Term::where('taxonomy', $taxonomy)->where('slug', $seg);
            if ($parentId === null) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $parentId);
            }
            $current = $query->first();
            if (!$current) {
                return null;
            }
            $parentId = $current->id;
        }

        return $current;
    }

    private function recordBelongsToCategory($record, \App\Models\Term $term, bool $includeDescendants): bool
    {
        $slugsToMatch = [strtolower($term->slug), strtolower($term->name)];

        if ($includeDescendants) {
            $queue = [$term->id];
            $guard = 0;
            while (!empty($queue) && $guard++ < 50) {
                $children = \App\Models\Term::where('taxonomy', $term->taxonomy)->whereIn('parent_id', $queue)->get();
                $queue = [];
                foreach ($children as $child) {
                    $slugsToMatch[] = strtolower($child->slug);
                    $slugsToMatch[] = strtolower($child->name);
                    $queue[] = $child->id;
                }
            }
        }

        $recordCats = array_map('strtolower', array_filter(array_merge(
            (array) ($record->categories ?? []),
            isset($record->category) ? [$record->category] : []
        )));

        return count(array_intersect($slugsToMatch, $recordCats)) > 0;
    }

    public function blog(Request $request)
    {
        abort_unless(ContentPermalink::isModuleEnabled('blog'), 404);
        $categories = \App\Models\BlogCategory::listForOptions();
        $category = $request->query('category');
        $tag = $request->query('tag');
        $query = SectionPost::published('blog');
        if (is_string($category) && isset($categories[$category])) {
            $query->whereJsonContains('categories', $category);
        }
        if (is_string($tag) && $tag !== '') {
            $query->where(function ($q) use ($tag) {
                $q->whereJsonContains('tags', $tag)
                    ->orWhereJsonContains('tags', \Illuminate\Support\Str::headline($tag))
                    ->orWhereJsonContains('tags', strtolower($tag));
            });
        }
        $articles = $query->paginate(12)->withQueryString();
        $data = $this->getCommonData();

        return view('frontend.blog', compact('data', 'articles', 'categories', 'category'));
    }

    public function article(string $slug)
    {
        abort_unless(ContentPermalink::isModuleEnabled('blog'), 404);
        $article = SectionPost::published('blog')->where('slug', $slug)->firstOrFail();
        $data = $this->getCommonData();

        return view('frontend.article', compact('data', 'article'));
    }

    public function submitEnquiry(Request $request)
    {
        abort_unless(ContentPermalink::isModuleEnabled('inquiries'), 404);
        if (\App\Support\Turnstile::isEnabled() && !\App\Support\Turnstile::verify($request->input('cf-turnstile-response'), $request->ip())) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Security verification failed. Please complete the Cloudflare Turnstile check and try again.',
                ], 422);
            }
            return back()->withInput()->withErrors([
                'cf-turnstile-response' => 'Security verification failed. Please complete the Cloudflare Turnstile check and try again.',
            ]);
        }
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:30',
            'service' => 'nullable|string|max:50',
            'message' => 'required|string|max:2000',
        ]);

        $inquiry = Inquiry::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'service' => $validated['service'] ?? 'general',
            'message' => $validated['message'],
            'ip_address' => $request->ip(),
            'status' => 'new',
        ]);

        \App\Support\FormMailer::sendAdminAndUser(
            'enquiry',
            'Website Enquiry',
            $inquiry->name,
            $inquiry->email,
            [
                'Name' => $inquiry->name,
                'Email' => $inquiry->email,
                'Phone' => $inquiry->phone,
                'Service' => $inquiry->service,
                'Message' => $inquiry->message,
            ],
            $request->ip()
        );

        if ($request->wantsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Thank you! Your enquiry has been received. Our team will contact you shortly.',
                'inquiry_id' => $inquiry->id,
            ], 201);
        }

        return back()->with('success', 'Thank you! Your enquiry has been sent successfully. We will get back to you shortly.');
    }
}
