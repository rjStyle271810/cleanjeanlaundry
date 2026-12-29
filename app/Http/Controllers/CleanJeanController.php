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

        if ($page = Page::published()->where('slug', $slug)->first()) {
            return $this->renderContent($page);
        }

        if (\App\Support\ContentPermalink::isPostTypePublic('services')
            && \App\Support\ContentPermalink::urlMode('services') === 'slug_only'
            && ($service = Service::published()->where('slug', $slug)->first())) {
            return $this->renderContent($service);
        }

        if (\App\Support\ContentPermalink::isPostTypePublic('blog')
            && ($post = SectionPost::published('blog')->where('slug', $slug)->first())) {
            return $this->renderContent($post);
        }

        foreach (AcfPostType::where('is_active', true)->where('publicly_queryable', true)->where('is_builtin', false)->where('url_mode', 'slug_only')->get() as $cpt) {
            if ($entry = CustomPostEntry::queryForType($cpt)->published()->where('slug', $slug)->first()) {
                return $this->renderContent($entry);
            }
        }

        abort(404);
    }

    public function service(string $slug)
    {
        abort_unless(\App\Support\ContentPermalink::isPostTypePublic('services'), 404);
        return $this->renderContent(Service::published()->where('slug', $slug)->firstOrFail());
    }

    public function serviceEntry(string $path)
    {
        abort_unless(\App\Support\ContentPermalink::isPostTypePublic('services'), 404);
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
        abort_unless(\App\Support\ContentPermalink::isPostTypePublic('blog'), 404);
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
        $keys = array_unique(array_merge($keys, ['default_seo', 'inner_banner', 'faq_section', 'header_section', 'company_information', 'social_section', 'newsletter_section']));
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
                $val = $record->formatted_value;
                if ($record->field?->type === 'textarea' && is_string($val)) {
                    $val = \App\Models\AcfField::formatTextarea($val, $record->field->options['new_lines'] ?? '');
                }
                $resolved[$key] = $val;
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
            foreach ($record->field->subFields as $child) {
                $entry = $grouped[$child->name] ?? null;
                if ($child->type === 'textarea' && is_string($entry)) {
                    $entry = \App\Models\AcfField::formatTextarea($entry, $child->options['new_lines'] ?? '');
                    $grouped[$child->name] = $entry;
                }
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
            $resolved[$key] = $grouped;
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
            $headerSec = (array) ($options->get('header_section')?->formatted_value ?? []);
            $pageBanner = $this->resolveBannerImageUrl($page->banner_image ?? null)
                ?? $this->resolveBannerImageUrl($headerSec['common_banner'] ?? null);
            $bannerStyle = $pageBanner
                ? 'background: url(' . e($pageBanner) . ') no-repeat center !important; background-size: cover;'
                : 'background: linear-gradient(135deg, #2d0b3a 0%, #6a1b5d 50%, #9b2c6f 100%) !important;';

            $moduleKey = $page instanceof CustomPostEntry ? 'cpt_' . $page->post_type : $type;
            $showBannerContent = Setting::get("module_banner_content_{$moduleKey}", '0') === '1';

            $bannerInner = '';
            if ($showBannerContent) {
                $ib = (array) ($resolved['inner_banner'] ?? []);
                $customBannerTitle = trim((string) ($ib['title'] ?? ''));
                $bannerTitleText = $customBannerTitle !== '' ? $customBannerTitle : (string) $page->title;
                $bannerContent = (string) ($ib['content'] ?? '');

                if ($bannerTitleText !== '') {
                    $bannerInner .= '<div class="heading">' . e($bannerTitleText) . '</div>';
                }
                if (trim(strip_tags($bannerContent)) !== '') {
                    $bannerInner .= '<div class="banner-content mt-2">' . \App\Support\RichText::render($bannerContent) . '</div>';
                }

                $btns = array_filter([
                    'primary' => (array) ($ib['primary_button'] ?? []),
                    'secondary' => (array) ($ib['secondary_button'] ?? []),
                ], fn ($b) => filled($b['title'] ?? null) && filled($b['url'] ?? null));
                if (!empty($btns)) {
                    $bannerInner .= '<div class="btn-wrap center d-flex flex-wrap justify-content-center gap-2 mt-3">';
                    foreach ($btns as $btnKey => $b) {
                        $bUrl = $this->link($b['url']);
                        $bTarget = ($b['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener"' : '';
                        $btnClass = $btnKey === 'secondary' ? 'cj-btn-discover wbtn' : 'cj-btn-discover';
                        $bannerInner .= '<a class="' . $btnClass . '" href="' . e($bUrl) . '"' . $bTarget . '>' . e($b['title']) . '</a>';
                    }
                    $bannerInner .= '</div>';
                }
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
        $companyInfo = (array) ($options->get('company_information')?->formatted_value ?? []);
        $email = (string) ($companyInfo['email_address'] ?? '');
        $seo = (array) ($options->get('default_seo')?->formatted_value ?? []);
        $defaultSeoTitle = $seo['default_meta_title'] ?? null;
        $defaultSeoDesc = $seo['default_meta_description'] ?? '';
        $defaultSeoImg = $this->resolveBannerImageUrl($seo['default_og_image'] ?? null);
        $defaultSeoCard = $seo['default_twitter_card'] ?? null;
        $metaTitle = $page->meta_title ?: ($defaultSeoTitle ?: $page->title);
        $metaDescription = $page->meta_description ?? $page->excerpt ?? $defaultSeoDesc;
        $social = [
            'title' => $page->og_title ?: $metaTitle,
            'description' => $page->og_description ?: $metaDescription,
            'image' => $page->og_image ? $this->resolveBannerImageUrl($page->og_image) : $defaultSeoImg,
            'card' => $page->twitter_card ?: $defaultSeoCard,
        ];
        $html = preg_replace('~<meta\b[^>]*\bname=["\x27]twitter:card["\x27][^>]*>~i', '', $html);
        $ibGroup = is_array($resolved['inner_banner'] ?? null) ? $resolved['inner_banner'] : [];
        $headingText = filled($ibGroup['title'] ?? null) ? (string) $ibGroup['title'] : $page->title;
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
                'canonicalUrl' => $this->resolveCanonicalUrl($page->canonical_url ?? null),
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
        $chrome = $this->renderDynamicChrome(
            $tokens['%%CJ_LOGO%%'],
            $tokens['%%CJ_MENU_header%%'],
            $tokens['%%CJ_MENU_footer_quick%%'],
            $tokens['%%CJ_MENU_footer_services%%'],
            $options
        );
        $html = preg_replace('~<header\b[^>]*id=["\']masthead["\'][^>]*>.*?</header>~is', $chrome['header'], $html, 1);
        $html = preg_replace('~<footer\b[^>]*class=["\'][^"\']*main-footer[^"\']*["\'][^>]*>.*?</footer>~is', $chrome['footer'], $html, 1);
        foreach (self::FORMS as $key => $label) {
            $tokens['%%CJ_ACTION_' . $key . '%%'] = e(route('clean-jean.form', $key));
        }
        $html = preg_replace_callback(
            '~<div\b[^>]*class=["\'][^"\']*\bwpcf7\b[^"\']*["\'][^>]*>.*?%%CJ_ACTION_(pickup|schedule)%%.*?</form>\s*</div>~is',
            function ($match) {
                $formKey = strtolower($match[1]);
                return view('theme.components.pickup-form', [
                    'action' => $formKey,
                    'idPrefix' => $formKey,
                    'timePickerId' => $formKey === 'schedule' ? 'popup_time_picker' : 'time_picker',
                    'timeInputId' => $formKey === 'schedule' ? 'popupTimePicker' : 'timePicker',
                ])->render();
            },
            $html
        );
        if (str_contains($html, '%%CJ_BLOG_ARCHIVE%%')) {
            $blogQuery = SectionPost::published('blog')->reorder();
            \App\Support\ModuleOrdering::applyFrontendOrder($blogQuery, 'blog');
            $posts = $blogQuery->paginate(6);
            $images = Media::whereIn('path', $posts->pluck('image')->filter())->get()->keyBy('path');
            $tokens['%%CJ_BLOG_ARCHIVE%%'] = view('theme.blog-list', [
                'posts' => $posts, 'images' => $images, 'label' => 'View Details', 'byline' => $title,
            ])->render();
        }
        foreach (['%%CJ_HOME_SERVICES%%' => true, '%%CJ_SERVICE_ARCHIVE%%' => false] as $token => $trending) {
            if (!str_contains($html, $token)) {
                continue;
            }
            $servicesQuery = Service::published()->reorder()->when($trending, fn ($query) => $query->where('is_trending', true));
            \App\Support\ModuleOrdering::applyFrontendOrder($servicesQuery, 'services');
            $services = $servicesQuery->get();
            $images = Media::whereIn('path', $services->pluck('image')->filter())->get()->keyBy('path');
            $tokens[$token] = view('theme.service-list', [
                'services' => $services, 'images' => $images, 'label' => 'Learn More',
            ])->render();
        }
        if (str_contains($html, '%%CJ_HOME_FAQ%%')) {
            $faqOpt = (array) ($options->get('faq_section')?->formatted_value ?? []);
            $section = [
                'eyebrow' => $faqOpt['faq_eyebrow'] ?? '',
                'title' => $faqOpt['faq_title'] ?? '',
                'content' => $faqOpt['faq_content'] ?? '',
                'image' => $faqOpt['faq_image'] ?? null,
                'button' => $faqOpt['faq_button'] ?? [],
            ];
            $button = (array) ($section['button'] ?? []);
            $button['url'] = $this->link($button['url'] ?? null);
            $tokens['%%CJ_HOME_FAQ%%'] = view('theme.home-faq', [
                'section' => $section, 'button' => $button,
                'image' => \App\Models\Media::find($section['image'] ?? null),
                'faqs' => \App\Models\Faq::published()->where('is_trending', true)->get(),
            ])->render();
        }
        foreach ([
            '%%CJ_SECTION_COUNTER%%' => ['view' => 'theme.components.counter', 'tag' => 'div', 'class' => ''],
            '%%CJ_SECTION_CTA%%' => ['view' => 'theme.components.cta', 'tag' => 'h2', 'class' => ''],
            '%%CJ_SECTION_HOW_IT_WORKS%%' => ['view' => 'theme.components.how-it-works', 'tag' => 'div', 'class' => ''],
            '%%CJ_SECTION_WHY_CHOOSE_US%%' => ['view' => 'theme.components.why-choose-us', 'tag' => 'div', 'class' => ''],
            '%%CJ_SECTION_PARTNERS%%' => ['view' => 'theme.components.partners', 'tag' => 'div', 'class' => ''],
        ] as $secToken => $secCfg) {
            if (str_contains($html, $secToken)) {
                $tokens[$secToken] = view($secCfg['view'], [
                    'tag' => $secCfg['tag'],
                    'class' => $secCfg['class'],
                    'resolveLink' => $this->link(...),
                ])->render();
            }
        }
        if (str_contains($html, '%%CJ_HOME_ABOUT%%')) {
            $about = (array) ($resolved['home_about'] ?? []);
            $aboutBtn = (array) ($about['button'] ?? []);
            $aboutBtn['url'] = $this->link($aboutBtn['url'] ?? null);
            $posterUrl = $this->resolveBannerImageUrl($about['image'] ?? null);
            $videoSrc = ($about['video_type'] ?? 'file') === 'link'
                ? trim((string) ($about['video_link'] ?? ''))
                : $this->resolveBannerImageUrl($about['video_file'] ?? null);
            $usps = is_array($about['usp'] ?? null) ? $about['usp'] : [];
            $aboutHtml = '<section class="homeabout section"><div class="container"><div class="row">';
            $aboutHtml .= '<div class="col-md-6 stickypart"><div class="leftpart stickycontent">';
            if ($videoSrc) {
                $aboutHtml .= '<video controls playsinline width="100%" height="100%" fetchpriority="high" preload="none" src="' . e($videoSrc) . '" poster="' . e($posterUrl) . '"></video>';
                $aboutHtml .= '<span class="playIcon"><img src="' . e(asset('assets/images/play.png')) . '" alt="Icon"></span>';
            } elseif ($posterUrl) {
                $aboutHtml .= '<img class="img-fluid" src="' . e($posterUrl) . '" alt="' . e($about['title'] ?? 'About') . '">';
            }
            $aboutHtml .= '</div></div><div class="col-md-6"><div class="rightpart">';
            if (filled($about['eyebrow'] ?? null)) $aboutHtml .= '<div class="title">' . e($about['eyebrow']) . '</div>';
            if (filled($about['title'] ?? null)) $aboutHtml .= '<h1 class="heading">' . e($about['title']) . '</h1>';
            if (filled($page->content ?? null)) $aboutHtml .= '<div class="editor-text">' . \App\Support\RichText::render($page->content) . '</div>';
            if (!empty($usps)) {
                $aboutHtml .= '<ul class="quality">';
                foreach ($usps as $u) {
                    $aboutHtml .= '<li>';
                    if (filled($u['title'] ?? null)) $aboutHtml .= '<div class="title">' . e($u['title']) . '</div>';
                    if (filled($u['description'] ?? ($u['content'] ?? null))) $aboutHtml .= '<p>' . e($u['description'] ?? $u['content']) . '</p>';
                    $aboutHtml .= '</li>';
                }
                $aboutHtml .= '</ul>';
            }
            if (filled($aboutBtn['title'] ?? null) && filled($aboutBtn['url'] ?? null)) {
                $aboutHtml .= '<div class="btn-wrap"><a class="cj-btn-about" href="' . e($aboutBtn['url']) . '"' . (($aboutBtn['target'] ?? '') === '_blank' ? ' target="_blank" rel="noopener"' : '') . '>' . e($aboutBtn['title']) . '</a></div>';
            }
            $aboutHtml .= '</div></div></div></div></section>';
            $tokens['%%CJ_HOME_ABOUT%%'] = $aboutHtml;
        }
        if (str_contains($html, '%%CJ_HOME_DISCOUNT%%')) {
            $disc = (array) ($resolved['home_discount'] ?? []);
            $discBg = $this->resolveBannerImageUrl($disc['background_image'] ?? null);
            $discBtn = (array) ($disc['button'] ?? []);
            $discUrl = $this->link($discBtn['url'] ?? null);
            $discHtml = '<section class="discover blur discount section"' . ($discBg ? ' style="background: url(' . e($discBg) . ') no-repeat center; background-size: cover;"' : '') . '><div class="container"><div class="text-left">';
            if (filled($disc['title'] ?? null)) $discHtml .= '<h2 class="heading w">' . e($disc['title']) . '</h2>';
            $discHtml .= '<div class="bannertext">';
            if (filled($disc['content'] ?? null)) $discHtml .= preg_match('/<(?:p|br)\b/i', (string) $disc['content']) ? $disc['content'] : '<p>' . e($disc['content']) . '</p>';
            if (filled($discBtn['title'] ?? null) && filled($discUrl)) {
                $discHtml .= '<div class="btn-wrap left"><a class="cj-btn-discover" href="' . e($discUrl) . '"' . (($discBtn['target'] ?? '') === '_blank' ? ' target="_blank" rel="noopener"' : '') . '>' . e($discBtn['title']) . '</a></div>';
            }
            $discHtml .= '</div></div></div></section>';
            $tokens['%%CJ_HOME_DISCOUNT%%'] = $discHtml;
        }
        if (str_contains($html, '%%CJ_ABOUT_INTRO%%')) {
            $ai = (array) ($resolved['about_intro'] ?? []);
            $img1 = $this->resolveBannerImageUrl($ai['image'] ?? null);
            $img2 = $this->resolveBannerImageUrl($ai['image_2'] ?? null);
            $aiHtml = '<section class="aboutpage section"><div class="container">';
            if ($img1 || $img2) {
                $aiHtml .= '<div class="aboutimage">';
                if ($img1) $aiHtml .= '<figure class="one"><img src="' . e($img1) . '" alt="' . e($ai['title'] ?? 'About') . '"></figure>';
                if ($img2) $aiHtml .= '<figure class="two"><img src="' . e($img2) . '" alt="' . e($ai['title'] ?? 'About') . '"></figure>';
                $aiHtml .= '</div>';
            }
            if (filled($ai['eyebrow'] ?? null)) $aiHtml .= '<div class="title">' . e($ai['eyebrow']) . '</div>';
            if (filled($ai['title'] ?? null)) $aiHtml .= '<h1 class="heading">' . e($ai['title']) . '</h1>';
            if (filled($page->content ?? null)) $aiHtml .= '<div class="editor-text">' . \App\Support\RichText::render($page->content) . '</div>';
            $aiHtml .= '</div></section>';
            $tokens['%%CJ_ABOUT_INTRO%%'] = $aiHtml;
        }
        if (str_contains($html, '%%CJ_ABOUT_VALUES%%')) {
            $av = (array) ($resolved['about_values'] ?? []);
            $avBg = $this->resolveBannerImageUrl($av['background_image'] ?? null);
            $avBtn = (array) ($av['button'] ?? []);
            $avUrl = $this->link($avBtn['url'] ?? null);
            $avHtml = '<section class="discover blur discount mb-0 values section"' . ($avBg ? ' style="background: url(' . e($avBg) . ') no-repeat center !important; background-size: cover;"' : '') . '><div class="container"><div class="text-left">';
            if (filled($av['eyebrow'] ?? null)) $avHtml .= '<div class="title">' . e($av['eyebrow']) . '</div>';
            if (filled($av['title'] ?? null)) $avHtml .= '<h2 class="heading w">' . e($av['title']) . '</h2>';
            $avHtml .= '<div class="bannertext">';
            if (filled($av['content'] ?? null)) $avHtml .= \App\Support\RichText::render($av['content']);
            if (filled($avBtn['title'] ?? null) && filled($avUrl)) {
                $avHtml .= '<div class="btn-wrap left"><a class="cj-btn-discover" href="' . e($avUrl) . '"' . (($avBtn['target'] ?? '') === '_blank' ? ' target="_blank" rel="noopener"' : '') . '>' . e($avBtn['title']) . '</a></div>';
            }
            $avHtml .= '</div></div></div></section>';
            $tokens['%%CJ_ABOUT_VALUES%%'] = $avHtml;
        }
        if (str_contains($html, '%%CJ_ABOUT_FEATURES%%')) {
            $afItems = array_filter((array) ($resolved['about_features']['items'] ?? []), fn ($it) => filled($it['title'] ?? null));
            $afHtml = '';
            if (!empty($afItems)) {
                $afHtml = '<section class="feature"><div class="container"><ul class="feature-list">';
                foreach ($afItems as $it) {
                    $afHtml .= '<li>' . e($it['title']) . '</li>';
                }
                $afHtml .= '</ul></div></section>';
            }
            $tokens['%%CJ_ABOUT_FEATURES%%'] = $afHtml;
        }
        if (str_contains($html, '%%CJ_ABOUT_SERVICES%%')) {
            $as = (array) ($resolved['about_services'] ?? []);
            $services = Service::published()->reorder('sort_order')->orderBy('id')->where('is_trending', true)->get();
            $sImages = Media::whereIn('path', $services->pluck('image')->filter())->get()->keyBy('path');
            $asHtml = '<section class="service section"><div class="container"><div class="sm_content">';
            if (filled($as['eyebrow'] ?? null)) $asHtml .= '<div class="title">' . e($as['eyebrow']) . '</div>';
            if (filled($as['title'] ?? null)) $asHtml .= '<div class="heading">' . e($as['title']) . '</div>';
            if (filled($as['content'] ?? null)) $asHtml .= '<div class="editor-text">' . \App\Support\RichText::render($as['content']) . '</div>';
            $asHtml .= '</div><div class="serviclist service_slider owl-carousel">';
            $asHtml .= view('theme.service-list', ['services' => $services, 'images' => $sImages, 'label' => 'Learn More', 'slider' => true])->render();
            $asHtml .= '</div></div></section>';
            $tokens['%%CJ_ABOUT_SERVICES%%'] = $asHtml;
        }
        if (str_contains($html, '%%CJ_BLOG_PAGE_HEADING%%')) {
            $bpTitle = trim((string) ($resolved['blog_page']['title'] ?? $page->title));
            $tokens['%%CJ_BLOG_PAGE_HEADING%%'] = $bpTitle !== '' ? '<h1 class="heading">' . e($bpTitle) . '</h1>' : '';
        }
        if (str_contains($html, '%%CJ_CONTACT_FORM_HEADER%%')) {
            $cf = (array) ($resolved['contact_form_section'] ?? []);
            $cfHtml = '';
            if (filled($cf['title'] ?? null)) $cfHtml .= '<h1 class="heading">' . e($cf['title']) . '</h1>';
            if (filled($cf['content'] ?? null)) $cfHtml .= '<div class="editor-text">' . (preg_match('/<(?:p|br)\b/i', (string) $cf['content']) ? $cf['content'] : e($cf['content'])) . '</div>';
            $tokens['%%CJ_CONTACT_FORM_HEADER%%'] = $cfHtml;
        }
        if (str_contains($html, '%%CJ_CONTACT_SIDEBAR%%')) {
            $cs = (array) ($resolved['contact_sidebar'] ?? []);
            $csBg = $this->resolveBannerImageUrl($cs['background_image'] ?? null);
            $socialItems = (array) (($options->get('social_section')?->formatted_value)['social_follow'] ?? []);
            $csHtml = '<div class="col-lg-4"><div class="smallbanner smallbanner_contact_page_footer_top"' . ($csBg ? ' style="background: url(' . e($csBg) . ') no-repeat center; background-size: cover;"' : '') . '><div class="content">';
            if (filled($cs['title'] ?? null)) $csHtml .= '<div class="heading">' . e($cs['title']) . '</div>';
            if (filled($cs['content'] ?? null)) $csHtml .= '<div class="bannertext">' . (preg_match('/<(?:p|br)\b/i', (string) $cs['content']) ? $cs['content'] : e($cs['content'])) . '</div>';
            $csHtml .= '<ul class="contactlist">';
            if (filled($cs['address'] ?? null)) {
                $addrUrl = $this->link($cs['address_url'] ?? null);
                $csHtml .= '<li><div class="ct">Address</div>' . ($addrUrl ? '<a href="' . e($addrUrl) . '" target="_blank" rel="noopener">' . e($cs['address']) . '</a>' : '<span>' . e($cs['address']) . '</span>') . '</li>';
            }
            if (filled($cs['phone'] ?? null)) {
                $tel = preg_replace('/[^0-9+]/', '', (string) $cs['phone']);
                $csHtml .= '<li><div class="ct">Phone</div><a href="tel:' . e($tel) . '">' . e($cs['phone']) . '</a></li>';
            }
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $csHtml .= '<li><div class="ct">Email</div><a href="mailto:' . e($email) . '">' . e($email) . '</a></li>';
            }
            if (!empty($socialItems)) {
                $csHtml .= '<li><div class="ct">Follow Us On</div><div class="social">';
                foreach ($socialItems as $soc) {
                    $sUrl = trim((string) ($soc['links'] ?? ''));
                    $sKey = trim((string) ($soc['icon'] ?? ''));
                    if ($sUrl !== '') {
                        $csHtml .= '<a href="' . e($sUrl) . '" class="rj_' . e($sKey) . '" aria-label="' . e(\App\Support\SocialIcon::label($sKey)) . '" target="_blank" rel="noopener"><i class="' . e(\App\Support\SocialIcon::faClass($sKey)) . '" aria-hidden="true"></i></a>';
                    }
                }
                $csHtml .= '</div></li>';
            }
            $csHtml .= '</ul></div></div></div>';
            $tokens['%%CJ_CONTACT_SIDEBAR%%'] = $csHtml;
        }
        if (str_contains($html, '%%CJ_FAQ_PAGE_HEADER%%')) {
            $fp = (array) ($resolved['faq_page'] ?? []);
            $fpHtml = '<div class="rj_content">';
            if (filled($fp['eyebrow'] ?? null)) $fpHtml .= '<div class="title">' . e($fp['eyebrow']) . '</div>';
            if (filled($fp['title'] ?? null)) $fpHtml .= '<h1 class="heading">' . e($fp['title']) . '</h1>';
            if (filled($fp['content'] ?? null)) $fpHtml .= '<div class="editor-text">' . (preg_match('/<(?:p|br)\b/i', (string) $fp['content']) ? $fp['content'] : '<p>' . e($fp['content']) . '</p>') . '</div>';
            $fpHtml .= '</div>';
            $tokens['%%CJ_FAQ_PAGE_HEADER%%'] = $fpHtml;
        }
        if (str_contains($html, '%%CJ_PRIVACY_CONTENT%%')) {
            $ppTitle = trim((string) ($resolved['privacy_page']['title'] ?? $page->title));
            $ppHtml = '<section class="defaultpage section"><div class="container">';
            if ($ppTitle !== '') $ppHtml .= '<div class="sm_content"><h1 class="heading">' . e($ppTitle) . '</h1></div>';
            if (filled($page->content ?? null)) $ppHtml .= '<div class="editor-text">' . \App\Support\RichText::render($page->content) . '</div>';
            $ppHtml .= '</div></section>';
            $tokens['%%CJ_PRIVACY_CONTENT%%'] = $ppHtml;
        }
        if (str_contains($html, '%%CJ_SERVICES_PAGE_HEADER%%')) {
            $sp = (array) ($resolved['services_page'] ?? []);
            $spHtml = '<div class="sm_content">';
            if (filled($sp['eyebrow'] ?? null)) $spHtml .= '<div class="title">' . e($sp['eyebrow']) . '</div>';
            if (filled($sp['title'] ?? null)) $spHtml .= '<h1 class="heading">' . e($sp['title']) . '</h1>';
            if (filled($sp['content'] ?? null)) $spHtml .= '<div class="editor-text">' . \App\Support\RichText::render($sp['content']) . '</div>';
            $spHtml .= '</div>';
            $tokens['%%CJ_SERVICES_PAGE_HEADER%%'] = $spHtml;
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
        if (str_contains($html, '%%CJ_HOME_PRICING%%')) {
            $pricingType = AcfPostType::where('post_type_key', 'pricing')->where('is_active', true)->first();
            if ($pricingType) {
                $pricingQuery = CustomPostEntry::queryForType($pricingType)->published();
                \App\Support\ModuleOrdering::applyFrontendOrder($pricingQuery, 'cpt_pricing');
                $pricingEntries = $pricingQuery->get();
                $pricingIds = $pricingEntries->pluck('id')->all();
                $priceValues = AcfFieldValue::where('entity_type', $pricingType->tableName())
                    ->whereIn('entity_id', $pricingIds)
                    ->where('field_name', 'price')
                    ->pluck('value', 'entity_id');
                $pricingMedia = Media::whereIn('path', $pricingEntries->pluck('image')->filter())->get()->keyBy('path');
                $items = $pricingEntries->map(function ($entry) use ($priceValues, $pricingMedia) {
                    $media = $entry->image ? $pricingMedia->get($entry->image) : null;
                    return [
                        'title' => $entry->title,
                        'price' => (string) ($priceValues->get($entry->id) ?? ''),
                        'image_url' => $media?->url ?? $this->resolveBannerImageUrl($entry->image),
                        'image_alt' => $media?->alt_text ?: $entry->title,
                    ];
                });
                $images = collect();
            } else {
                $items = (array) ($resolved['home_pricing']['items'] ?? []);
                $images = Media::whereIn('id', collect($items)->pluck('image')->filter(fn ($id) => ctype_digit((string) $id)))
                    ->get()->keyBy('id');
            }
            $tokens['%%CJ_HOME_PRICING%%'] = view('theme.home-rows', [
                'kind' => 'pricing', 'items' => $items, 'images' => $images, 'resolveLink' => $this->link(...),
            ])->render();
        }
        if (str_contains($html, '%%CJ_HOME_TESTIMONIALS%%')) {
            $testQuery = SectionPost::published('testimonials')->where('is_trending', true);
            \App\Support\ModuleOrdering::applyFrontendOrder($testQuery, 'testimonials');
            $items = $testQuery->get()->map(fn ($t) => [
                'title' => $t->title,
                'role' => $t->eyebrow,
                'content' => strip_tags((string) $t->content),
                'image_url' => $this->resolveBannerImageUrl($t->image),
            ]);
            $tokens['%%CJ_HOME_TESTIMONIALS%%'] = view('theme.home-rows', [
                'kind' => 'testimonials', 'items' => $items, 'images' => collect(), 'resolveLink' => $this->link(...),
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

        $output = strtr($html, $tokens);

        $servicesBase = \App\Support\ContentPermalink::baseSlug('services');
        $output = preg_replace(
            '~(href=["\'](?:https?://[^"\']+)?(?:/cleanjeanlaundry_laravel)?)/service(?=/|["\'])~i',
            '$1/' . $servicesBase,
            $output
        );

        if (str_contains($output, 'class="breadcrumb"')) {
            $crumbs = '<li><a href="' . e(route('home')) . '">Home</a></li>';
            if ($page instanceof Service) {
                $ptLabel = AcfPostType::where('post_type_key', 'services')->value('plural_label') ?: 'Services';
                $crumbs .= '<li><a href="' . e(route('services.index')) . '">' . e($ptLabel) . '</a></li>';
            } elseif ($page instanceof SectionPost) {
                $ptLabel = AcfPostType::where('post_type_key', 'blog')->value('plural_label') ?: 'Blog';
                $crumbs .= '<li><a href="' . e(route('blog.index')) . '">' . e($ptLabel) . '</a></li>';
            } elseif ($page instanceof CustomPostEntry) {
                $pt = AcfPostType::where('post_type_key', $page->post_type_key)->first();
                if ($pt) {
                    $crumbs .= '<li><a href="' . e(url($pt->effectiveBaseSlug())) . '">' . e($pt->plural_label) . '</a></li>';
                }
            }
            $crumbs .= '<li class="current">' . e($page->title) . '</li>';
            $output = preg_replace(
                '~<div class="breadcrumb">\s*<div class="container">\s*<ul>.*?</ul>\s*</div>\s*</div>~is',
                '<div class="breadcrumb"><div class="container"><ul>' . $crumbs . '</ul></div></div>',
                $output,
                1
            );
        }

        if ($page instanceof Service && str_contains($output, 'class="smallbanner"')) {
            $sCta = (array) ($resolved['service_cta'] ?? []);
            $sCtaBg = $this->resolveBannerImageUrl($sCta['background_image'] ?? null);
            $sCtaTitle = trim((string) ($sCta['title'] ?? ''));
            $sCtaContent = trim((string) ($sCta['content'] ?? ''));
            $sCtaBtn = (array) ($sCta['button'] ?? []);
            $sCtaBtnTitle = trim((string) ($sCtaBtn['title'] ?? ''));
            $sCtaBtnRawUrl = trim((string) ($sCtaBtn['url'] ?? ''));
            $sCtaBtnUrl = $this->link($sCtaBtnRawUrl);
            $sCtaBtnTarget = ($sCtaBtn['target'] ?? '_self') === '_blank' ? ' target="_blank" rel="noopener"' : '';
            $isPopupBtn = $sCtaBtnRawUrl === '#schedule-popup' || $sCtaBtnRawUrl === '#';

            $ctaHtml = '';
            if ($sCtaTitle !== '' || $sCtaContent !== '' || $sCtaBg) {
                $ctaStyle = $sCtaBg ? ' style="background: url(' . e($sCtaBg) . ') no-repeat center; background-size: cover;"' : '';
                $ctaHtml = '<div class="smallbanner"' . $ctaStyle . '><div class="content">';
                if ($sCtaTitle !== '') {
                    $ctaHtml .= '<div class="heading">' . e($sCtaTitle) . '</div>';
                }
                if ($sCtaContent !== '') {
                    $ctaHtml .= '<div class="bannertext">' . (preg_match('/<(?:p|br)\b/i', $sCtaContent) ? $sCtaContent : e($sCtaContent)) . '</div>';
                }
                if ($sCtaBtnTitle !== '' && ($sCtaBtnUrl !== '' || $isPopupBtn)) {
                    $href = $isPopupBtn ? 'javascript:void(0)' : e($sCtaBtnUrl);
                    $btnClass = 'cj-btn-start' . ($isPopupBtn ? ' popupFormClick' : '');
                    $ctaHtml .= '<div class="btn-wrap left"><a href="' . $href . '" class="' . $btnClass . '"' . $sCtaBtnTarget . '>' . e($sCtaBtnTitle) . '</a></div>';
                }
                $ctaHtml .= '</div></div>';
            }

            $output = preg_replace(
                '~<div class="smallbanner"[^>]*>.*?</div>\s*</div>\s*</div>~is',
                $ctaHtml,
                $output,
                1
            );
        }

        $bodyScript = option_field('body_script');
        if (is_string($bodyScript) && trim($bodyScript) !== '') {
            $output = preg_replace('~(<body\b[^>]*>)~i', '$1' . "\n" . $bodyScript, $output, 1);
        }

        if (\App\Support\Turnstile::isEnabled()) {
            $widget = \App\Support\Turnstile::widgetHtml();
            $output = preg_replace_callback(
                '~<form\b[^>]*method=["\']post["\'][^>]*>.*?</form>~is',
                function ($match) use ($widget) {
                    $formHtml = $match[0];
                    if (str_contains($formHtml, 'cf-turnstile')) {
                        return $formHtml;
                    }
                    $wrapped = '<div class="col-12 my-2 d-flex justify-content-center">' . $widget . '</div>';
                    if (preg_match('~<div\b[^>]*class=["\'][^"\']*col-sm-12\s+text-center[^"\']*["\'][^>]*>~i', $formHtml)) {
                        return preg_replace('~(<div\b[^>]*class=["\'][^"\']*col-sm-12\s+text-center[^"\']*["\'][^>]*>)~i', $wrapped . '$1', $formHtml, 1);
                    }
                    if (preg_match('~<(?:input|button)\b[^>]*type=["\']submit["\'][^>]*>~i', $formHtml)) {
                        return preg_replace('~(<(?:input|button)\b[^>]*type=["\']submit["\'][^>]*>)~i', $wrapped . '$1', $formHtml, 1);
                    }
                    return str_ireplace('</form>', $wrapped . '</form>', $formHtml);
                },
                $output
            );
            if (str_contains($output, 'cf-turnstile')) {
                $output = str_ireplace('</body>', \App\Support\Turnstile::scriptTag() . "\n</body>", $output);
            }
        }

        if ($turnstileErr = session('errors')?->first('cf-turnstile-response')) {
            $banner = '<div class="alert alert-danger text-center m-0 rounded-0" role="alert">' . e($turnstileErr) . '</div>';
            $output = preg_replace('~(<body\b[^>]*>)~i', '$1' . $banner, $output, 1);
        }

        return response($output);
    }

    public function category(string $kind, string $slug)
    {
        if ($kind === 'services') {
            abort_unless(\App\Support\ContentPermalink::isServicesCategoryEnabled(), 404);
            $category = Term::where('taxonomy', 'service_category')->where('slug', $slug)->firstOrFail();
            $records = Service::published()
                ->where(fn ($query) => $query->where('category', $slug)->orWhereJsonContains('categories', $slug))
                ->paginate(20);
        } else {
            abort_unless(\App\Support\ContentPermalink::isBlogCategoryEnabled(), 404);
            $category = BlogCategory::where('slug', $slug)->firstOrFail();
            $records = SectionPost::published('blog')->whereJsonContains('categories', $slug)->paginate(20);
        }

        return $this->renderCatalog($category, $records, fn ($entry) => $kind === 'services'
            ? \App\Support\ContentPermalink::url($entry)
            : \App\Support\ContentPermalink::blogUrl($entry));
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
            'canonicalUrl' => $this->resolveCanonicalUrl($category->canonical_url ?? null),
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

    public function errorChrome(): array
    {
        $logoPath = Setting::get('website_logo');
        $logo = $logoPath ? Media::where('path', $logoPath)->first() : null;
        $title = Setting::get('site_name', 'Clean Jean Laundry');
        $brand = $logo
            ? '<img class="custom-logo" width="145" height="82" src="' . e($logo->url) . '" alt="' . e($logo->alt_text ?: $logo->title) . '">'
            : e($title);
        $iconPath = Setting::get('site_icon');
        $icon = $iconPath ? Media::where('path', $iconPath)->first() : null;
        $logoHtml = '<a class="custom-logo-link" href="' . e(route('home')) . '">' . $brand . '</a>';

        $menuHtml = [];
        foreach ([
            'header' => ['header-menu-list', 'menu'],
            'footer_quick' => ['primary-menu-list', 'quick-links'],
            'footer_services' => ['sevice-menu-list', 'sevice-links'],
        ] as $location => [$id, $class]) {
            $menu = Menu::byLocation($location);
            $menuHtml[$location] = $menu ? view('theme.menu', [
                'rows' => $menu->items()->get()->groupBy('parent_id'),
                'id' => $id,
                'class' => $class,
                'parent' => null,
                'resolve' => $this->link(...),
            ])->render() : '';
        }

        $options = AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)
            ->whereIn('field_name', ['header_section', 'company_information', 'social_section', 'newsletter_section'])
            ->get()->keyBy('field_name');

        $chrome = $this->renderDynamicChrome(
            $logoHtml,
            $menuHtml['header'],
            $menuHtml['footer_quick'],
            $menuHtml['footer_services'],
            $options
        );

        return [
            'siteName' => $title,
            'icon' => $icon,
            'headerHtml' => $chrome['header'],
            'footerHtml' => $chrome['footer'],
        ];
    }

    private function renderDynamicChrome(string $logoHtml, string $headerMenuHtml, string $footerQuickHtml, string $footerServicesHtml, $options): array
    {
        $headerSection = (array) ($options->get('header_section')?->formatted_value ?? []);
        $companyInfo = (array) ($options->get('company_information')?->formatted_value ?? []);
        $socialSection = (array) ($options->get('social_section')?->formatted_value ?? []);
        $socialFollow = (array) ($socialSection['social_follow'] ?? []);
        $newsletterSection = (array) ($options->get('newsletter_section')?->formatted_value ?? []);

        return [
            'header' => view('theme.header', [
                'logoHtml' => $logoHtml,
                'headerMenuHtml' => $headerMenuHtml,
                'headerSection' => $headerSection,
                'resolveLink' => $this->link(...),
            ])->render(),
            'footer' => view('theme.footer', [
                'companyInfo' => $companyInfo,
                'socialFollow' => $socialFollow,
                'newsletterSection' => $newsletterSection,
                'footerQuickHtml' => $footerQuickHtml,
                'footerServicesHtml' => $footerServicesHtml,
            ])->render(),
        ];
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
        $tyOptions = AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)
            ->whereIn('field_name', ['header_section', 'company_information', 'social_section', 'default_seo', 'newsletter_section'])
            ->get()->keyBy('field_name');
        $seo = (array) ($tyOptions->get('default_seo')?->formatted_value ?? []);
        $defaultSeoImg = $this->resolveBannerImageUrl($seo['default_og_image'] ?? null);
        $defaultSeoCard = $seo['default_twitter_card'] ?? 'summary_large_image';
        $social = [
            'title' => $page->og_title ?: ($page->meta_title ?: $thankYouTitle),
            'description' => $page->og_description ?: ($page->meta_description ?: $message),
            'image' => $page->og_image ? $this->resolveBannerImageUrl($page->og_image) : $defaultSeoImg,
            'card' => $page->twitter_card ?: $defaultSeoCard,
        ];
        $pageIndex = $page->page_index ?? true;
        $metaKeywords = $page->meta_keywords ?? null;
        $canonicalUrl = $this->resolveCanonicalUrl($page->canonical_url ?? null);

        $logoHtml = '<a class="custom-logo-link" href="' . e(route('home')) . '">' . $brand . '</a>';
        $menuHtml = [];
        foreach (['header' => ['header-menu-list', 'menu'], 'footer_quick' => ['primary-menu-list', 'quick-links'], 'footer_services' => ['sevice-menu-list', 'sevice-links']] as $location => [$id, $class]) {
            $menu = Menu::byLocation($location);
            $menuHtml[$location] = $menu ? view('theme.menu', [
                'rows' => $menu->items()->get()->groupBy('parent_id'), 'id' => $id, 'class' => $class,
                'parent' => null, 'resolve' => $this->link(...),
            ])->render() : '';
        }
        $chrome = $this->renderDynamicChrome($logoHtml, $menuHtml['header'], $menuHtml['footer_quick'], $menuHtml['footer_services'], $tyOptions);
        $headerHtml = $chrome['header'];
        $footerHtml = $chrome['footer'];

        return view('theme.thank-you', compact(
            'page', 'eyebrow', 'thankYouTitle', 'message', 'note', 'thankYouImage',
            'btnLabel', 'btnUrl', 'secLabel', 'secUrl', 'icon', 'social', 'headerHtml', 'footerHtml',
            'pageIndex', 'metaKeywords', 'canonicalUrl'
        ));
    }

    public function submit(Request $request, string $form)
    {
        abort_unless(isset(self::FORMS[$form]), 404);
        if (\App\Support\Turnstile::isEnabled() && !\App\Support\Turnstile::verify($request->input('cf-turnstile-response'), $request->ip())) {
            return back()->withInput()->withErrors([
                'cf-turnstile-response' => 'Security verification failed. Please complete the Cloudflare Turnstile check and try again.',
            ]);
        }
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
        $labelMap = [
            'nn' => 'Name',
            'ne' => 'Email',
            'author' => 'Name',
            'date' => 'Pickup Date',
            'date-time' => 'Pickup Time',
        ];
        $details = collect($data)
            ->filter(fn ($entry) => filled($entry))
            ->mapWithKeys(fn ($entry, $key) => [($labelMap[$key] ?? Str::headline($key)) => $entry])
            ->all();

        $lead = Inquiry::create([
            'name' => $data['nn'] ?? $data['author'] ?? (trim(($data['first-name'] ?? '') . ' ' . ($data['last-name'] ?? '')) ?: 'Anonymous'),
            'email' => $data['ne'] ?? $data['email'] ?? '',
            'phone' => $data['phone'] ?? null,
            'service' => self::FORMS[$form],
            'message' => collect($details)->map(fn ($entry, $label) => $label . ': ' . $entry)->implode("\n"),
            'status' => 'new', 'ip_address' => $request->ip(),
        ]);

        \App\Support\FormMailer::sendAdminAndUser(
            $form,
            self::FORMS[$form],
            $lead->name,
            $lead->email,
            $details,
            $request->ip()
        );

        return redirect()->route('thank-you')->with('clean_jean_success', 'Thank you. Your submission has been received.');
    }

    private function resolveCanonicalUrl(?string $customCanonical): string
    {
        $base = filled($customCanonical) ? trim((string) $customCanonical) : url()->current();
        $pageNum = request()->integer('page', 1);
        if ($pageNum > 1) {
            $sep = str_contains($base, '?') ? '&' : '?';
            return str_contains($base, 'page=') ? $base : ($base . $sep . 'page=' . $pageNum);
        }
        return $base;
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











