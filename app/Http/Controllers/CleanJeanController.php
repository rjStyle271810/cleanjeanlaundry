<?php

namespace App\Http\Controllers;

use App\Models\{AcfFieldValue, AcfPostType, BlogCategory, CustomPostEntry, Inquiry, Media, Menu, Page, SectionPost, Service, Setting, Term};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Mail, File};
use Illuminate\Support\Str;

class CleanJeanController extends Controller
{
    public const FORMS = [
        'pickup' => 'Pickup Request',
        'schedule' => 'Schedule a Service',
        'newsletter' => 'Newsletter',
        'comment' => 'Blog Comment',
    ];

    public function show(Request $request, string $slug = 'home')
    {
        if ($request->filled('s') && $slug === 'home') {
            $term = $request->validate(['s' => 'required|string|max:100'])['s'];
            $pages = Page::published()->where('title', 'like', '%' . $term . '%')->paginate(20)->withQueryString();
            return view('theme.search', compact('pages', 'term'));
        }

        return $this->renderContent(Page::published()->where('slug', $slug)->first() ?? SectionPost::published('blog')->where('slug', $slug)->firstOrFail());
    }

    public function service(string $slug)
    {
        return $this->renderContent(Service::published()->where('slug', $slug)->firstOrFail());
    }

    public function serviceEntry(string $path)
    {
        $slug = basename(trim($path, '/'));
        $entry = Service::published()->where('slug', $slug)->first();
        if ($entry) {
            return $this->renderContent($entry);
        }
        $category = Term::where('taxonomy', 'service_category')->where('slug', $slug)->first();
        if ($category) {
            return $this->category('services', $slug);
        }
        return app(FrontendController::class)->resolveServicePath(request(), $path);
    }

    public function blogEntry(string $path)
    {
        $entry = SectionPost::published('blog')->where('slug', basename($path))->first();
        if ($entry) {
            return $this->renderContent($entry);
        }
        return app(FrontendController::class)->resolveBlogPath($path);
    }

    private function renderContent(Page|Service|SectionPost|CustomPostEntry $page)
    {
        $type = match (true) {
            $page instanceof Service => 'services',
            $page instanceof SectionPost => 'blog',
            $page instanceof CustomPostEntry => 'custom', 
            default => 'pages',
        };
        $path = storage_path('app/clean-jean/' . $type . '-' . $page->id . '.html');
        if (!File::exists($path)) {
            if ($type === 'blog' && File::exists(storage_path('app/clean-jean/blog-3.html'))) {
                $path = storage_path('app/clean-jean/blog-3.html');
            } else {
                return $this->renderShell($page);
            }
        }

        $html = File::get($path);
        preg_match_all('/%%CJ_FIELD_(\w+)%%/', $html, $matches);
        $keys = array_map(fn ($key) => explode('__', $key, 2)[0], $matches[1]);
        $keys = array_unique(array_merge($keys, ['cj_service_more', 'cj_blog_more', 'cj_contact_email', 'cj_default_seo', 'default_banner', 'banner', 'banner_title', 'banner_content', 'banner_image']));
        $options = AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)
            ->where(function ($query) use ($keys) {
                $query->whereIn('field_name', $keys)
                    ->orWhereHas('field.subFields', fn ($children) => $children->whereIn('name', $keys));
            })
            ->with('field.subFields')->get()->keyBy('field_name');
        $values = $page->customFieldValues()->with('field.subFields')->get()->keyBy('field_name');
        $fields = $values->union($options);
        $resolved = [];
        $imageIds = [];
        foreach ($fields as $key => $record) {
            if ($record->field?->type !== 'group') {
                $resolved[$key] = $record->formatted_value;
                if ($record->field?->type === 'image') {
                    $imageIds[$key] = $record->value;
                }
            }
        }
        foreach ($fields as $key => $record) {
            if ($record->field?->type !== 'group') {
                continue;
            }
            $grouped = (array) $record->formatted_value;
            $resolved[$key] = $grouped;
            foreach ($record->field->subFields as $child) {
                $entry = $grouped[$child->name] ?? null;
                $resolved[$child->name] = $entry;
                if ($child->type === 'image') {
                    $imageIds[$child->name] = $entry;
                } elseif ($child->type === 'link') {
                    $resolved[$child->name] = is_array($entry) ? ($entry['url'] ?? '') : $entry;
                    foreach (['url', 'title', 'target'] as $part) {
                        $resolved[$child->name.'__'.$part] = $part === 'target'
                            ? (($entry[$part] ?? null) === '_blank' ? '_blank' : '_self')
                            : ($entry[$part] ?? '');
                    }
                }
            }
        }
        $media = Media::whereIn('id', collect($imageIds)->filter(fn ($id) => ctype_digit((string) $id))->unique())->get()->keyBy('id');
        $value = fn (string $key) => is_scalar($resolved[$key] ?? null) ? (string) $resolved[$key] : '';
        $html = preg_replace_callback('/<img\b[^>]*\sdata-cj-image="%%CJ_FIELD_(\w+)%%"[^>]*>/i', function ($match) use ($media, $value) {
            $image = $media->get($value($match[1]));
            if (!$image) {
                return '';
            }
            $attributes = 'src="' . e($image->url) . '" alt="' . e(filled($image->alt_text) ? $image->alt_text : $image->title) . '"';
            return str_replace('data-cj-image="%%CJ_FIELD_' . $match[1] . '%%"', $attributes, $match[0]);
        }, $html);
        $html = preg_replace_callback('/<video\b[^>]*\sdata-cj-video="%%CJ_FIELD_(\w+)%%"\sdata-cj-poster="%%CJ_FIELD_(\w+)%%"[^>]*><\/video>/i', function ($match) use ($media, $value) {
            $path = $value($match[1]);
            $video = Media::where('path', $path)->where('mime_type', 'like', 'video/%')->first();
            if (!$video) {
                return '';
            }
            $poster = $media->get($value($match[2]));
            $attributes = 'src="' . e($video->url) . '"' . ($poster ? ' poster="' . e($poster->url) . '"' : '');
            return preg_replace('/data-cj-video="[^"]+"\sdata-cj-poster="[^"]+"/', $attributes, $match[0]);
        }, $html);
        $html = preg_replace_callback('/href="%%CJ_FIELD_(\w+)%%"/', fn ($match) => 'href="' . e($this->link($value($match[1]))) . '"', $html);
        $html = preg_replace_callback('/%%CJ_FIELD_(\w+)%%/', function ($match) use ($imageIds, $media, $value) {
            $key = $match[1];
            return e(array_key_exists($key, $imageIds) ? $media->get($value($key))?->url : $value($key));
        }, $html);
        if (str_contains($html, 'class="inner-banner"')) {
            $pageBanner = $this->resolveBannerImageUrl($page->banner_image ?? null)
                ?? $this->resolveBannerImageUrl($resolved['banner']['image'] ?? null)
                ?? $this->resolveBannerImageUrl($resolved['banner_image'] ?? null)
                ?? $this->resolveBannerImageUrl($options->get('default_banner')?->value ?? null);
            $bannerStyle = $pageBanner
                ? 'background: url(' . e($pageBanner) . ') no-repeat center !important; background-size: cover;'
                : 'background: linear-gradient(135deg, #2d0b3a 0%, #6a1b5d 50%, #9b2c6f 100%) !important;';

            $moduleKey = $page instanceof CustomPostEntry ? 'cpt_' . $page->post_type : $type;
            $showBannerTitle = Setting::get("module_banner_title_{$moduleKey}", '0') === '1';
            $customBannerTitle = trim((string) (($resolved['banner']['title'] ?? null) ?: ($resolved['banner_title'] ?? '')));
            $bannerTitleText = $customBannerTitle !== '' ? $customBannerTitle : (string) $page->title;
            $bannerContent = (string) (($resolved['banner']['content'] ?? null) ?: ($resolved['banner_content'] ?? ''));

            $bannerInner = '';
            if ($showBannerTitle && $bannerTitleText !== '') {
                $bannerInner .= '<div class="heading">' . e($bannerTitleText) . '</div>';
            }
            if (trim(strip_tags($bannerContent)) !== '') {
                $bannerInner .= '<div class="banner-content mt-2">' . \App\Support\RichText::render($bannerContent) . '</div>';
            }

            $html = preg_replace_callback(
                '~<div class="inner-banner"[^>]*>(.*?)<div class="bannertext">.*?</div>(\s*</div>\s*</div>\s*</div>)~is',
                fn ($m) => '<div class="inner-banner" style="' . $bannerStyle . '">' . $m[1] . '<div class="bannertext">' . $bannerInner . '</div>' . $m[2],
                $html,
                1
            );
        }
        $logoPath = Setting::get('website_logo');
        $logo = $logoPath ? Media::where('path', $logoPath)->first() : null;
        $title = Setting::get('site_name');
        $brand = $logo
            ? '<img class="custom-logo" width="145" height="82" src="' . e($logo->url) . '" alt="' . e($logo->alt_text ?: $logo->title) . '">'
            : e($title);
        $iconPath = Setting::get('site_icon');
        $icon = $iconPath ? Media::where('path', $iconPath)->first() : null;
        $email = $value('cj_contact_email');
        $seo = $resolved['cj_default_seo'] ?? [];
        $metaTitle = $page->meta_title ?: ($seo['title'] ?? $page->title);
        $metaDescription = $page->meta_description ?? $page->excerpt ?? ($seo['description'] ?? '');
        $social = [
            'title' => $page->og_title ?: $metaTitle,
            'description' => $page->og_description ?: $metaDescription,
            'image' => $page->og_image ? asset($page->og_image) : Media::find($seo['image'] ?? null)?->url,
            'card' => $page->twitter_card ?: ($seo['twitter_card'] ?? null),
        ];
        $html = preg_replace('~<meta\b[^>]*\bname=["\x27]twitter:card["\x27][^>]*>~i', '', $html);
        $bannerGroup = is_array($resolved['banner'] ?? null) ? $resolved['banner'] : [];
        $headingText = filled($bannerGroup['title'] ?? null) ? (string) $bannerGroup['title'] : $page->title;
        $tokens = [
            '%%CJ_CONTACT_EMAIL%%' => filter_var($email, FILTER_VALIDATE_EMAIL)
                ? '<a href="mailto:' . e($email) . '">' . e($email) . '</a>' : '',
            '%%CJ_BASE%%' => e(url('/')),
            '%%CJ_HEADING%%' => e($headingText),
            '%%CJ_TITLE%%' => e($metaTitle),
            '%%CJ_DESCRIPTION%%' => e($metaDescription),
            '%%CJ_LOGO%%' => '<a class="custom-logo-link" href="' . e(route('home')) . '">' . $brand . '</a>',
            '%%CJ_CSRF%%' => csrf_field(),
            '%%CJ_HEAD%%' => view('theme.head', [
                'icon' => $icon,
                'social' => $social,
                'pageIndex' => $page->page_index ?? true,
                'metaKeywords' => $page->meta_keywords ?? null,
                'canonicalUrl' => $page->canonical_url ?? null,
            ])->render(),
            '%%CJ_FOOT%%' => view('theme.foot')->render(),
            '%%CJ_ACTION_search%%' => e(route('home')),
        ];
        foreach (['header' => ['header-menu-list', 'menu'], 'footer_quick' => ['primary-menu-list', 'quick-links'], 'footer_services' => ['sevice-menu-list', 'sevice-links']] as $location => [$id, $class]) {
            $menu = Menu::byLocation($location);
            $tokens['%%CJ_MENU_' . $location . '%%'] = $menu ? view('theme.menu', [
                'rows' => $menu->items()->get()->groupBy('parent_id'), 'id' => $id, 'class' => $class,
                'parent' => null, 'resolve' => $this->link(...),
            ])->render() : '';
        }
        foreach (self::FORMS as $key => $label) {
            $tokens['%%CJ_ACTION_' . $key . '%%'] = e(route('clean-jean.form', $key));
        }
        if (str_contains($html, '%%CJ_BLOG_ARCHIVE%%')) {
            $posts = SectionPost::published('blog')->reorder()->latest('published_at')->latest('id')->paginate(6);
            $images = Media::whereIn('path', $posts->pluck('image')->filter())->get()->keyBy('path');
            $tokens['%%CJ_BLOG_ARCHIVE%%'] = view('theme.blog-list', [
                'posts' => $posts, 'images' => $images, 'label' => $value('cj_blog_more'), 'byline' => $title,
            ])->render();
        }
        foreach (['%%CJ_HOME_SERVICES%%' => true, '%%CJ_SERVICE_ARCHIVE%%' => false] as $token => $trending) {
            if (!str_contains($html, $token)) {
                continue;
            }
            $services = Service::published()->reorder('sort_order')->orderBy('id')->when($trending, fn ($query) => $query->where('is_trending', true))->get();
            $images = Media::whereIn('path', $services->pluck('image')->filter())->get()->keyBy('path');
            $tokens[$token] = view('theme.service-list', [
                'services' => $services, 'images' => $images, 'label' => $value('cj_service_more'),
            ])->render();
        }
        if (str_contains($html, '%%CJ_HOME_FAQ%%')) {
            $section = $resolved['cj_home_faq'] ?? [];
            $button = (array) ($section['button'] ?? []);
            $button['url'] = $this->link($button['url'] ?? null);
            $tokens['%%CJ_HOME_FAQ%%'] = view('theme.home-faq', [
                'section' => $section, 'button' => $button,
                'image' => \App\Models\Media::find($section['image'] ?? null),
                'faqs' => \App\Models\Faq::published()->where('is_trending', true)->get(),
            ])->render();
        }
        if (str_contains($html, '%%CJ_FAQ_LIST%%')) {
            $tokens['%%CJ_FAQ_LIST%%'] = view('theme.faq-items', [
                'faqs' => \App\Models\Faq::published()->get(), 'showNumbers' => true,
            ])->render();
        }
        if (str_contains($html, '%%CJ_HOME_HERO_SLIDES%%')) {
            $bannersQuery = SectionPost::published('banners')->with('customFieldValues');
            \App\Support\ModuleOrdering::applyFrontendOrder($bannersQuery, 'banners');
            $bannerItems = $bannersQuery->get()->map(function ($banner) {
                $acf = $banner->customFieldValues->keyBy('field_name');
                $valOf = fn (string $k) => $acf->get($k)?->formatted_value;
                $bgUrl = $this->resolveBannerImageUrl($banner->image ?: $banner->mobile_image);
                $mobileUrl = $this->resolveBannerImageUrl($banner->mobile_image);
                $primary = (array) ($valOf('primary_button') ?? $banner->button_url ? [
                    'title' => $banner->button_label,
                    'url' => $banner->button_url,
                    'target' => '_self',
                ] : []);
                if (is_array($valOf('primary_button')) && !empty($valOf('primary_button')['title'])) {
                    $primary = (array) $valOf('primary_button');
                }
                $secondary = is_array($valOf('secondary_button')) ? (array) $valOf('secondary_button') : [
                    'title' => $banner->secondary_label,
                    'url' => $banner->secondary_url,
                    'target' => '_self',
                ];
                return [
                    'title' => $banner->title,
                    'subtitle' => $valOf('subtitle') ?: $banner->eyebrow,
                    'content' => $valOf('content') ?: $banner->content,
                    'bg_url' => $bgUrl,
                    'mobile_url' => $mobileUrl,
                    'primary_button' => $primary,
                    'secondary_button' => $secondary,
                ];
            });
            $tokens['%%CJ_HOME_HERO_SLIDES%%'] = view('theme.home-rows', [
                'kind' => 'hero_slides',
                'items' => $bannerItems,
                'images' => collect(),
                'resolveLink' => $this->link(...),
            ])->render();
        }
        foreach (['pricing', 'testimonials'] as $sectionKey) {
            $token = '%%CJ_HOME_'.Str::upper($sectionKey).'%%';
            if (!str_contains($html, $token)) {
                continue;
            }
            $items = $resolved['cj_home_'.$sectionKey] ?? [];
            $images = Media::whereIn('id', collect($items)->pluck('image')->filter(fn ($id) => ctype_digit((string) $id)))
                ->get()->keyBy('id');
            $tokens[$token] = view('theme.home-rows', [
                'kind' => $sectionKey, 'items' => $items, 'images' => $images, 'resolveLink' => $this->link(...),
            ])->render();
        }
        if (Setting::get('accessibility_tools_enabled', '1') !== '1') {
            $html = preg_replace('~<nav\b[^>]*\bid=["\x27]pojo-a11y-toolbar["\x27][^>]*>.*?</nav>~is', '', $html);
            $html = preg_replace('~<a\b[^>]*\bid=["\x27]pojo-a11y-skip-content["\x27][^>]*>.*?</a>~is', '', $html);
        }

        if ($page instanceof SectionPost) {
            $tokens['%%CJ_POST_CONTENT%%'] = (string) ($page->content ?? '');
            $postImg = $page->image ? Media::where('path', $page->image)->first() : null;
            $tokens['%%CJ_POST_IMAGE%%'] = $postImg
                ? '<figure class="full-img"><img src="' . e($postImg->url) . '" alt="' . e($postImg->alt_text ?: $page->title) . '"></figure>'
                : '';
            $bannerPath = $page->banner_image ?: $page->image;
            $tokens['%%CJ_POST_BANNER_URL%%'] = $bannerPath ? asset($bannerPath) : '';
        }

        return response(strtr($html, $tokens));
    }

    public function category(string $kind, string $slug)
    {
        if ($kind === 'services') {
            $category = Term::where('taxonomy', 'service_category')->where('slug', $slug)->firstOrFail();
            $records = Service::published()
                ->where(fn ($query) => $query->where('category', $slug)->orWhereJsonContains('categories', $slug))
                ->paginate(20);
        } else {
            $category = BlogCategory::where('slug', $slug)->firstOrFail();
            $records = SectionPost::published('blog')->whereJsonContains('categories', $slug)->paginate(20);
        }

        return $this->renderCatalog($category, $records, fn ($entry) => $kind === 'services'
            ? route('clean-jean.service', $entry->slug) : route('pages.show', $entry->slug));
    }

    public function customCategory(string $type, string $taxonomy, string $slug)
    {
        $postType = AcfPostType::where('post_type_key', $type)->where('is_active', true)->where('publicly_queryable', true)->firstOrFail();
        $tax = $postType->linkedTaxonomies()->firstWhere('taxonomy_key', $taxonomy);
        abort_unless($tax?->is_public && $tax->publicly_queryable, 404);
        $category = Term::where('taxonomy', $taxonomy)->where('slug', $slug)->firstOrFail();
        $records = CustomPostEntry::queryForType($postType)->published()->whereJsonContains('categories->'.$taxonomy, $slug)->paginate(20);

        return $this->renderCatalog($category, $records, fn ($entry) => $this->customEntryUrl($postType, $entry, $category));
    }

    public function customEntry(string $type, string $slug)
    {
        $postType = AcfPostType::where('post_type_key', $type)->where('is_active', true)->where('publicly_queryable', true)->firstOrFail();
        $entry = CustomPostEntry::queryForType($postType)->published()->where('slug', $slug)->firstOrFail();

        return $this->renderContent($entry);
    }

    private function customEntryUrl(AcfPostType $type, CustomPostEntry $entry, Term $term): string
    {
        $pieces = match ($type->url_mode) {
            'cat_subcat_post' => array_filter([$term->parent?->slug, $term->slug, $entry->slug]),
            'cat_post' => [$term->slug, $entry->slug],
            default => [$entry->slug],
        };

        return url($type->effectiveBaseSlug().'/'.implode('/', $pieces));
    }

    private function renderCatalog($category, $records, callable $url)
    {
        $iconPath = Setting::get('site_icon');
        $icon = $iconPath ? Media::where('path', $iconPath)->first() : null;
        $social = [
            'title' => $category->og_title ?: ($category->meta_title ?: $category->name),
            'description' => $category->og_description ?: ($category->meta_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $category->description), 160)),
            'image' => $category->og_image ? asset($category->og_image) : null,
            'card' => $category->twitter_card ?: 'summary_large_image',
        ];
        $headHtml = view('theme.head', [
            'icon' => $icon,
            'social' => $social,
            'pageIndex' => $category->page_index ?? true,
            'metaKeywords' => $category->meta_keywords ?? null,
            'canonicalUrl' => $category->canonical_url ?? null,
        ])->render();
        $content = view('theme.catalog', compact('records', 'url'))->render();
        return view('theme.page', [
            'page' => (object) [
                'title' => $category->name,
                'content' => $category->description,
                'meta_title' => $category->meta_title ?? null,
                'meta_description' => $category->meta_description ?? null,
            ],
            'listing' => $content,
            'headHtml' => $headHtml,
        ]);
    }

    private function resolveBannerImageUrl(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        if (ctype_digit((string) $value)) {
            return Media::find((int) $value)?->url;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        if (str_starts_with($str, 'http://') || str_starts_with($str, 'https://') || str_starts_with($str, '/')) {
            return $str;
        }
        return asset($str);
    }

    private function renderShell(Page|Service|SectionPost|CustomPostEntry $page)
    {
        $image = $page->image ? Media::where('path', $page->image)->first() : null;
        return view('theme.page', compact('page', 'image'));
    }

    public function thankYou()
    {
        $page = Page::published()->where('slug', 'thank-you')->firstOrFail();
        $fields = $page->customFieldValues()->with('field')->get()->keyBy('field_name');
        $ty = (array) ($fields->get('thank_you')?->formatted_value ?? []);
        $val = fn (string $key, string $default = '') => (string) (filled($ty[$key] ?? null) ? $ty[$key] : $default);

        $eyebrow = $val('eyebrow', 'Submission Received');
        $thankYouTitle = $val('title', $page->title ?: 'Thank You!');
        $message = $val('message', 'Thank you for contacting Clean Jean Laundry. We have received your submission and will get back to you shortly.');
        $note = $val('note', '');
        $imgId = $val('image');
        $thankYouImage = ctype_digit($imgId) ? Media::find((int) $imgId) : null;
        $btnLabel = $val('button_label', 'Back to Home');
        $btnUrl = $this->link($val('button_url', '/')) ?: route('home');
        $secLabel = $val('secondary_label', '');
        $secUrl = $this->link($val('secondary_url', '/services')) ?: route('services.index');

        $logoPath = Setting::get('website_logo');
        $logo = $logoPath ? Media::where('path', $logoPath)->first() : null;
        $title = Setting::get('site_name', 'Clean Jean Laundry');
        $brand = $logo
            ? '<img class="custom-logo" width="145" height="82" src="' . e($logo->url) . '" alt="' . e($logo->alt_text ?: $logo->title) . '">'
            : e($title);
        $iconPath = Setting::get('site_icon');
        $icon = $iconPath ? Media::where('path', $iconPath)->first() : null;
        $social = [
            'title' => $page->og_title ?: ($page->meta_title ?: $thankYouTitle),
            'description' => $page->og_description ?: ($page->meta_description ?: $message),
            'image' => $page->og_image ? asset($page->og_image) : null,
            'card' => $page->twitter_card ?: 'summary_large_image',
        ];

        $headerHtml = '';
        $footerHtml = '';
        $refPath = storage_path('app/clean-jean/pages-1.html');
        if (File::exists($refPath)) {
            $ref = File::get($refPath);
            if (preg_match('~(<header\b[^>]*id=["\']masthead["\'][^>]*>.*?</header>)~is', $ref, $hm)) {
                $headerHtml = $hm[1];
            }
            if (preg_match('~(<footer\b[^>]*class=["\'][^"\']*main-footer[^"\']*["\'][^>]*>.*?</footer>)~is', $ref, $fm)) {
                $footerHtml = $fm[1];
            }
            $tokens = [
                '%%CJ_LOGO%%' => '<a class="custom-logo-link" href="' . e(route('home')) . '">' . $brand . '</a>',
                '%%CJ_BASE%%' => e(url('/')),
            ];
            foreach (['header' => ['header-menu-list', 'menu'], 'footer_quick' => ['primary-menu-list', 'quick-links'], 'footer_services' => ['sevice-menu-list', 'sevice-links']] as $location => [$id, $class]) {
                $menu = Menu::byLocation($location);
                $tokens['%%CJ_MENU_' . $location . '%%'] = $menu ? view('theme.menu', [
                    'rows' => $menu->items()->get()->groupBy('parent_id'), 'id' => $id, 'class' => $class,
                    'parent' => null, 'resolve' => $this->link(...),
                ])->render() : '';
            }
            $headerHtml = strtr($headerHtml, $tokens);
            $footerHtml = strtr($footerHtml, $tokens);
        }

        return view('theme.thank-you', compact(
            'page', 'eyebrow', 'thankYouTitle', 'message', 'note', 'thankYouImage',
            'btnLabel', 'btnUrl', 'secLabel', 'secUrl', 'icon', 'social', 'headerHtml', 'footerHtml'
        ));
    }

    public function submit(Request $request, string $form)
    {
        abort_unless(isset(self::FORMS[$form]), 404);
        $rules = match ($form) {
            'newsletter' => ['nn' => 'nullable|string|max:160', 'ne' => 'required|email|max:190'],
            'comment' => ['comment' => 'required|string|max:5000', 'author' => 'nullable|string|max:160', 'email' => 'nullable|email|max:190', 'url' => 'nullable|url:http,https|max:300'],
            default => [
                'first-name' => 'required|string|max:80', 'last-name' => 'required|string|max:80',
                'email' => 'required|email|max:190', 'phone' => 'required|string|max:40',
                'date' => ['required', 'date_format:d/m/Y,Y-m-d'], 'date-time' => 'required|string|max:40', 'message' => 'nullable|string|max:2000',
            ],
        };
        $data = $request->validate($rules);
        $lead = Inquiry::create([
            'name' => $data['nn'] ?? $data['author'] ?? (trim(($data['first-name'] ?? '') . ' ' . ($data['last-name'] ?? '')) ?: 'Anonymous'),
            'email' => $data['ne'] ?? $data['email'] ?? '',
            'phone' => $data['phone'] ?? null,
            'service' => self::FORMS[$form],
            'message' => collect($data)->filter(fn ($entry) => filled($entry))->map(fn ($entry, $key) => Str::headline($key) . ': ' . $entry)->implode("\n"),
            'status' => 'new', 'ip_address' => $request->ip(),
        ]);

        if (Setting::get('mail_host') && ($recipient = Setting::get('contact_email'))) {
            try {
                Mail::raw($lead->message, fn ($mail) => $mail->to($recipient)->subject($lead->service));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        return redirect()->route('thank-you')->with('clean_jean_success', 'Thank you. Your submission has been received.');
    }

    private function link(?string $link): string
    {
        $link = trim((string) $link);
        if ($link === '' || preg_match('/[\x00-\x20\\\\]/', $link)) {
            return '';
        }
        if (str_starts_with($link, '#')) {
            return $link;
        }
        $link = preg_replace('~^https?://(?:www\.)?cleanjeanlaundry\.ie(?=/|$)~i', '', $link);
        $appUrl = rtrim(url('/'), '/');
        if (str_starts_with($link, $appUrl . '/')) {
            return $link;
        }
        if ($link === '' || (str_starts_with($link, '/') && !str_starts_with($link, '//'))) {
            $link = preg_replace('~^/wp-content/uploads/~', '/uploads/clean-jean/', $link);
            return url($link);
        }
        return preg_match('~^(?:https?://|mailto:|tel:)~i', $link) ? $link : '';
    }
}











