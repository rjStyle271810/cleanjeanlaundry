<?php

namespace Database\Seeders;

use App\Models\{AcfField, AcfFieldGroup, AcfFieldValue, Media, Page, SectionPost, Service, Setting};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, File};
use Illuminate\Support\Str;

class CleanJeanAcfRebuildSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Snapshot existing structured values before cleaning orphaned ACF rows
        $snapshotKeys = [
            'cj_home_hero_slides',
            'cj_home_pricing',
            'cj_home_testimonials',
            'cj_home_faq',
            'cj_default_seo',
            'cj_service_more',
            'cj_blog_more',
            'cj_contact_email',
        ];
        $snapshots = [];
        foreach ($snapshotKeys as $key) {
            $row = AcfFieldValue::where('field_name', $key)->first();
            if ($row) {
                $snapshots[$key] = $row->value;
            }
        }

        // 2. Bake raw %%CJ_FIELD_cj_*%% tokens in storage/app/clean-jean/*.html so frontend never breaks
        $this->bakeLegacyTokensInTemplates();

        // 3. Remove all orphaned ACF fields & values (keep only group_global_options_VPuFrXja)
        $keepGroupIds = AcfFieldGroup::where('key', 'group_global_options_VPuFrXja')->pluck('id')->all();
        $keepFieldIds = AcfField::whereIn('field_group_id', $keepGroupIds)->pluck('id')->all();

        AcfFieldValue::whereNotIn('field_id', $keepFieldIds)->delete();
        AcfField::whereNotIn('field_group_id', $keepGroupIds)->delete();

        // Remove any old clean_jean_* groups if re-running
        $oldGroupIds = AcfFieldGroup::withTrashed()
            ->where('key', 'like', 'cj_%')
            ->orWhere('key', 'like', 'clean_jean_%')
            ->pluck('id')
            ->all();
        if ($oldGroupIds) {
            $oldFieldIds = AcfField::whereIn('field_group_id', $oldGroupIds)->pluck('id')->all();
            if ($oldFieldIds) {
                AcfFieldValue::whereIn('field_id', $oldFieldIds)->delete();
                AcfField::whereIn('field_id', $oldFieldIds)->delete();
            }
            AcfFieldGroup::withTrashed()->whereIn('id', $oldGroupIds)->forceDelete();
        }

        // 4. Create Global Shared Content Group (General Settings)
        $this->seedGlobalGroup($snapshots);

        // 5. Create Page-wise ACF Field Groups
        $this->seedHomePageGroup($snapshots);
        $this->seedInnerPagesGroups();

        // 6. Create Post-wise ACF Field Group (Services)
        $this->seedServicePostGroup();
    }

    private function bakeLegacyTokensInTemplates(): void
    {
        $files = File::glob(storage_path('app/clean-jean/*.html'));
        if (!$files) {
            return;
        }

        $allValues = AcfFieldValue::with('field.subFields')->get();
        $options = $allValues->where('entity_type', 'option')->keyBy('field_name');
        $byEntity = $allValues->where('entity_type', '!=', 'option')
            ->groupBy(fn ($r) => $r->entity_type . ':' . $r->entity_id);

        foreach ($files as $file) {
            $basename = basename($file);
            if (!preg_match('/^(pages|services|blog)-(\d+)\.html$/', $basename, $m)) {
                continue;
            }
            $entityType = match ($m[1]) {
                'services' => Service::class,
                'blog' => SectionPost::class,
                default => Page::class,
            };
            $entityId = (int) $m[2];
            $entityVals = ($byEntity->get($entityType . ':' . $entityId) ?? collect())->keyBy('field_name');
            $merged = $entityVals->union($options);

            $resolved = [];
            $imageIds = [];
            foreach ($merged as $key => $rec) {
                if ($rec->field?->type !== 'group') {
                    $resolved[$key] = $rec->formatted_value;
                    if ($rec->field?->type === 'image') {
                        $imageIds[$key] = $rec->value;
                    }
                }
            }
            foreach ($merged as $key => $rec) {
                if ($rec->field?->type !== 'group') {
                    continue;
                }
                $grouped = (array) $rec->formatted_value;
                foreach ($rec->field->subFields as $child) {
                    $entry = $grouped[$child->name] ?? null;
                    $resolved[$child->name] = is_array($entry) ? ($entry['url'] ?? '') : $entry;
                    if ($child->type === 'image') {
                        $imageIds[$child->name] = $entry;
                    } elseif ($child->type === 'link' && is_array($entry)) {
                        foreach (['url', 'title', 'target'] as $part) {
                            $resolved[$child->name . '__' . $part] = $part === 'target'
                                ? (($entry[$part] ?? null) === '_blank' ? '_blank' : '_self')
                                : ($entry[$part] ?? '');
                        }
                    }
                }
            }

            $media = Media::whereIn('id', collect($imageIds)->filter(fn ($id) => ctype_digit((string) $id))->unique())
                ->get()->keyBy('id');
            $val = fn (string $k) => is_scalar($resolved[$k] ?? null) ? (string) $resolved[$k] : '';

            $html = File::get($file);
            if (!str_contains($html, '%%CJ_FIELD_')) {
                continue;
            }

            $html = preg_replace_callback('/<img\b[^>]*\sdata-cj-image="%%CJ_FIELD_(\w+)%%"[^>]*>/i', function ($match) use ($media, $val) {
                $image = $media->get($val($match[1]));
                if (!$image) {
                    return '';
                }
                $attrs = 'src="' . e($image->url) . '" alt="' . e(filled($image->alt_text) ? $image->alt_text : $image->title) . '"';
                return str_replace('data-cj-image="%%CJ_FIELD_' . $match[1] . '%%"', $attrs, $match[0]);
            }, $html);

            $html = preg_replace_callback('/<video\b[^>]*\sdata-cj-video="%%CJ_FIELD_(\w+)%%"\sdata-cj-poster="%%CJ_FIELD_(\w+)%%"[^>]*><\/video>/i', function ($match) use ($media, $val) {
                $path = $val($match[1]);
                $video = Media::where('path', $path)->where('mime_type', 'like', 'video/%')->first();
                if (!$video) {
                    return '';
                }
                $poster = $media->get($val($match[2]));
                $attrs = 'src="' . e($video->url) . '"' . ($poster ? ' poster="' . e($poster->url) . '"' : '');
                return preg_replace('/data-cj-video="[^"]+"\sdata-cj-poster="[^"]+"/', $attrs, $match[0]);
            }, $html);

            $html = preg_replace_callback('/href="%%CJ_FIELD_(\w+)%%"/', function ($match) use ($val) {
                $url = $val($match[1]);
                $url = $this->normalizeInternalUrl($url);
                return 'href="' . e($url) . '"';
            }, $html);

            $html = preg_replace_callback('/%%CJ_FIELD_(\w+)%%/', function ($match) use ($imageIds, $media, $val) {
                $key = $match[1];
                if (array_key_exists($key, $imageIds)) {
                    return e((string) ($media->get($val($key))?->url ?? ''));
                }
                return e($val($key));
            }, $html);

            File::put($file, $html);
        }
    }

    private function normalizeInternalUrl(?string $url): string
    {
        $url = trim((string) $url);
        if ($url === '' || $url === '#') {
            return '#';
        }
        if (str_contains($url, 'cleanjeanlaundry.ie')) {
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            return match ($path) {
                '', 'index' => route('home'),
                'about-us' => route('about'),
                'services' => route('services.index'),
                'faq' => route('faqs'),
                'blog' => route('blog.index'),
                'contact-us' => route('contact'),
                'privacy-policy' => route('privacy'),
                default => url('/' . $path),
            };
        }
        return $url;
    }

    private function seedGlobalGroup(array $snapshots): void
    {
        $group = AcfFieldGroup::create([
            'key' => 'cj_global_shared',
            'title' => 'Global Shared Content & Settings',
            'description' => 'Shared labels, contact info, statistics, how it works, partners, and default SEO.',
            'location_rules' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'general_settings']]],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $order = 1;
        $this->addField($group, 'tab_global_labels', 'Labels & Contact', 'tab', $order++);
        $this->addOptionValue($group, 'cj_service_more', 'Service Button Label', 'text', $snapshots['cj_service_more'] ?? 'Learn More', $order++);
        $this->addOptionValue($group, 'cj_blog_more', 'Blog Button Label', 'text', $snapshots['cj_blog_more'] ?? 'View Details', $order++);
        $this->addOptionValue($group, 'cj_contact_email', 'Contact Email', 'email', $snapshots['cj_contact_email'] ?? 'info@cleanjeanlaundry.ie', $order++);
        $this->addOptionValue($group, 'cj_contact_phone', 'Contact Phone', 'text', '+353 59 863 2979', $order++);
        $this->addOptionValue($group, 'cj_contact_address', 'Contact Address', 'textarea', '45 Leinster Street, Athy, Co. Kildare, R14 X382, Ireland', $order++);

        $this->addField($group, 'tab_global_seo', 'Default SEO', 'tab', $order++);
        $seoData = isset($snapshots['cj_default_seo']) ? json_decode((string) $snapshots['cj_default_seo'], true) : [];
        if (!is_array($seoData)) {
            $seoData = [];
        }
        $seoGroup = $this->addField($group, 'cj_default_seo', 'Default SEO Settings', 'group', $order++);
        $this->addSubField($group, $seoGroup, 'title', 'Default Meta Title', 'text', 1);
        $this->addSubField($group, $seoGroup, 'description', 'Default Meta Description', 'textarea', 2);
        $this->addSubField($group, $seoGroup, 'image', 'Default OG Image', 'image', 3, ['return_format' => 'id']);
        $this->addSubField($group, $seoGroup, 'twitter_card', 'Twitter Card Type', 'text', 4);
        $this->saveOptionValue($seoGroup, [
            'title' => $seoData['title'] ?? 'Dry Cleaners Kildare & Athy | Clean Jean Laundry',
            'description' => $seoData['description'] ?? 'Get your laundry sparkling clean with Clean Jean Laundry in Kildare & Athy.',
            'image' => $seoData['image'] ?? '',
            'twitter_card' => $seoData['twitter_card'] ?? 'summary_large_image',
        ]);
    }

    private function seedHomePageGroup(array $snapshots): void
    {
        $home = Page::where('slug', 'home')->first();
        if (!$home) {
            return;
        }

        $group = AcfFieldGroup::create([
            'key' => 'cj_page_home',
            'title' => 'Home Page Sections',
            'description' => 'Hero banners, About intro, Discount offer, Services, Pricing, Testimonials, and FAQ preview.',
            'location_rules' => [[
                ['param' => 'post_type', 'operator' => '==', 'value' => 'pages'],
                ['param' => 'page', 'operator' => '==', 'value' => (string) $home->id],
            ]],
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $order = 1;
        // Tab: Hero Banner Slides
        $this->addField($group, 'tab_home_hero', 'Hero Banner', 'tab', $order++);
        $heroRep = $this->addField($group, 'cj_home_hero_slides', 'Hero Banner Slides', 'repeater', $order++);
        $this->addSubField($group, $heroRep, 'title', 'Slide Title', 'text', 1);
        $this->addSubField($group, $heroRep, 'content', 'Subtitle / Offer Text', 'textarea', 2);
        $this->addSubField($group, $heroRep, 'note', 'Small Note', 'text', 3);
        $this->addSubField($group, $heroRep, 'image', 'Banner Image', 'image', 4, ['return_format' => 'id']);
        $heroVal = isset($snapshots['cj_home_hero_slides']) ? json_decode((string) $snapshots['cj_home_hero_slides'], true) : [];
        $this->saveEntityValue($group, $home, $heroRep, is_array($heroVal) ? $heroVal : []);

        // Tab: About Introduction
        $this->addField($group, 'tab_home_about', 'About Introduction', 'tab', $order++);
        $aboutHtml = File::exists(base_path('html/index.html')) ? File::get(base_path('html/index.html')) : '';
        $aboutTitle = $this->extractBetween($aboutHtml, 'class="homeabout', '</h2>') ?: '20+ Years of Excellence in Laundry & Dry Cleaning';
        $this->addEntityField($group, $home, 'cj_home_about_eyebrow', 'About Eyebrow', 'text', 'About Clean Jean Laundry', $order++);
        $this->addEntityField($group, $home, 'cj_home_about_title', 'About Heading', 'text', trim(strip_tags($aboutTitle)), $order++);
        $this->addEntityField($group, $home, 'cj_home_about_content', 'About Content', 'textarea', $home->meta_description ?? '', $order++);
        $aboutImg = Media::where('filename', 'like', '%about%')->first();
        $this->addEntityField($group, $home, 'cj_home_about_image', 'About Image', 'image', (string) ($aboutImg?->id ?? ''), $order++, ['return_format' => 'id']);

        // Tab: Pricing
        $this->addField($group, 'tab_home_pricing', 'Pricing', 'tab', $order++);
        $pricingRep = $this->addField($group, 'cj_home_pricing', 'Pricing Items', 'repeater', $order++);
        $this->addSubField($group, $pricingRep, 'title', 'Service / Garment', 'text', 1);
        $this->addSubField($group, $pricingRep, 'price', 'Price', 'text', 2);
        $this->addSubField($group, $pricingRep, 'image', 'Image', 'image', 3, ['return_format' => 'id']);
        $pricingVal = isset($snapshots['cj_home_pricing']) ? json_decode((string) $snapshots['cj_home_pricing'], true) : [];
        $this->saveEntityValue($group, $home, $pricingRep, is_array($pricingVal) ? $pricingVal : []);

        // Tab: Testimonials
        $this->addField($group, 'tab_home_testimonials', 'Testimonials', 'tab', $order++);
        $testRep = $this->addField($group, 'cj_home_testimonials', 'Customer Testimonials', 'repeater', $order++);
        $this->addSubField($group, $testRep, 'content', 'Quote', 'textarea', 1);
        $this->addSubField($group, $testRep, 'name', 'Customer Name', 'text', 2);
        $this->addSubField($group, $testRep, 'rating', 'Rating (1-5)', 'number', 3);
        $testVal = isset($snapshots['cj_home_testimonials']) ? json_decode((string) $snapshots['cj_home_testimonials'], true) : [];
        $this->saveEntityValue($group, $home, $testRep, is_array($testVal) ? $testVal : []);

        // Tab: FAQ Preview
        $this->addField($group, 'tab_home_faq', 'FAQ Preview', 'tab', $order++);
        $faqGroup = $this->addField($group, 'cj_home_faq', 'Home FAQ Section', 'group', $order++);
        $this->addSubField($group, $faqGroup, 'eyebrow', 'Eyebrow', 'text', 1);
        $this->addSubField($group, $faqGroup, 'title', 'Title', 'text', 2);
        $this->addSubField($group, $faqGroup, 'content', 'Content', 'textarea', 3);
        $this->addSubField($group, $faqGroup, 'image', 'Image', 'image', 4, ['return_format' => 'id']);
        $this->addSubField($group, $faqGroup, 'button', 'Button Link', 'link', 5);
        $faqVal = isset($snapshots['cj_home_faq']) ? json_decode((string) $snapshots['cj_home_faq'], true) : [];
        $this->saveEntityValue($group, $home, $faqGroup, is_array($faqVal) ? $faqVal : [
            'eyebrow' => 'Frequently asked questions:',
            'title' => 'Your Laundry Queries, Answered!',
            'content' => 'Have questions about our laundry, dry cleaning, or ironing services? Explore our most common answers below.',
            'image' => '',
            'button' => ['url' => route('faqs'), 'title' => 'View All', 'target' => '_self'],
        ]);
    }

    private function seedInnerPagesGroups(): void
    {
        $innerPages = [
            'about-us' => ['title' => 'About Us Page Sections', 'eyebrow' => 'About Us', 'banner' => 'About Clean Jean Laundry'],
            'services' => ['title' => 'Services Page Sections', 'eyebrow' => 'Our Services', 'banner' => 'Explore Our Full Suite of Services'],
            'faq' => ['title' => 'FAQ Page Sections', 'eyebrow' => 'FAQs', 'banner' => 'Your Laundry Queries, Answered!'],
            'blog' => ['title' => 'Blog Page Sections', 'eyebrow' => 'Our Blog', 'banner' => 'Our Latest Blog'],
            'contact-us' => ['title' => 'Contact Us Page Sections', 'eyebrow' => 'Contact Us', 'banner' => 'Get In Touch With Us'],
            'privacy-policy' => ['title' => 'Privacy Policy Page Sections', 'eyebrow' => 'Legal', 'banner' => 'Privacy Policy'],
        ];

        $sort = 3;
        foreach ($innerPages as $slug => $meta) {
            $page = Page::where('slug', $slug)->first();
            if (!$page) {
                continue;
            }
            $group = AcfFieldGroup::create([
                'key' => 'cj_page_' . str_replace('-', '_', $slug),
                'title' => $meta['title'],
                'description' => "Page-specific banner and content sections for {$page->title}.",
                'location_rules' => [[
                    ['param' => 'post_type', 'operator' => '==', 'value' => 'pages'],
                    ['param' => 'page', 'operator' => '==', 'value' => (string) $page->id],
                ]],
                'is_active' => true,
                'sort_order' => $sort++,
            ]);

            $order = 1;
            $this->addField($group, "tab_{$slug}_banner", 'Page Banner', 'tab', $order++);
            $this->addEntityField($group, $page, 'banner_eyebrow', 'Banner Eyebrow', 'text', $meta['eyebrow'], $order++);
            $this->addEntityField($group, $page, 'banner_title', 'Banner Heading', 'text', $meta['banner'], $order++);
            $bannerImg = $page->banner_image
                ? Media::where('path', $page->banner_image)->first()
                : Media::where('filename', 'like', '%banner%')->first();
            $this->addEntityField($group, $page, 'banner_image', 'Banner Image', 'image', (string) ($bannerImg?->id ?? ''), $order++, ['return_format' => 'id']);

            $this->addField($group, "tab_{$slug}_content", 'Page Content', 'tab', $order++);
            $this->addEntityField($group, $page, 'section_intro', 'Section Introduction', 'textarea', (string) ($page->meta_description ?? ''), $order++);

            if ($slug === 'contact-us') {
                $this->addEntityField($group, $page, 'contact_phone', 'Phone Number', 'text', '+353 59 863 2979', $order++);
                $this->addEntityField($group, $page, 'contact_email', 'Email Address', 'email', 'info@cleanjeanlaundry.ie', $order++);
                $this->addEntityField($group, $page, 'contact_address', 'Address', 'textarea', '45 Leinster Street, Athy, Co. Kildare, R14 X382, Ireland', $order++);
                $this->addEntityField($group, $page, 'opening_hours', 'Opening Hours', 'text', 'Mon - Sat: 9:00 AM - 6:00 PM', $order++);
            }
        }
    }

    private function seedServicePostGroup(): void
    {
        $group = AcfFieldGroup::create([
            'key' => 'cj_post_service',
            'title' => 'Service Post Fields',
            'description' => 'Banner, subtitle, highlights, and call-to-action fields for all Services.',
            'location_rules' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'services']]],
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $order = 1;
        $fBanner = $this->addField($group, 'service_banner_image', 'Service Banner Image', 'image', $order++, ['return_format' => 'id']);
        $fSub = $this->addField($group, 'service_subtitle', 'Service Subtitle', 'text', $order++);
        $fCtaTitle = $this->addField($group, 'service_cta_title', 'CTA Heading', 'text', $order++);
        $fCtaLabel = $this->addField($group, 'service_cta_button_label', 'CTA Button Label', 'text', $order++);
        $fCtaUrl = $this->addField($group, 'service_cta_button_url', 'CTA Button URL', 'text', $order++);

        foreach (Service::all() as $service) {
            $img = $service->image ? Media::where('path', $service->image)->first() : null;
            $this->saveEntityValue($group, $service, $fBanner, (string) ($img?->id ?? ''));
            $this->saveEntityValue($group, $service, $fSub, Str::limit((string) $service->short_description, 160));
            $this->saveEntityValue($group, $service, $fCtaTitle, "Book {$service->title} Today");
            $this->saveEntityValue($group, $service, $fCtaLabel, 'Schedule a Pickup');
            $this->saveEntityValue($group, $service, $fCtaUrl, '/contact');
        }
    }

    private function seedBlogPostGroup(): void
    {
        $group = AcfFieldGroup::create([
            'key' => 'cj_post_blog',
            'title' => 'Blog Post Fields',
            'description' => 'Banner image, reading time, and highlight quote for all Blog posts.',
            'location_rules' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'blog']]],
            'is_active' => true,
            'sort_order' => 11,
        ]);

        $order = 1;
        $fBanner = $this->addField($group, 'blog_banner_image', 'Blog Banner Image', 'image', $order++, ['return_format' => 'id']);
        $fReadTime = $this->addField($group, 'blog_reading_time', 'Reading Time', 'text', $order++);
        $fQuote = $this->addField($group, 'blog_highlight_quote', 'Highlight Quote', 'textarea', $order++);

        foreach (SectionPost::where('kind', 'blog')->get() as $post) {
            $img = $post->image ? Media::where('path', $post->image)->first() : null;
            $words = str_word_count(strip_tags((string) $post->content));
            $mins = max(2, (int) ceil($words / 200));
            $this->saveEntityValue($group, $post, $fBanner, (string) ($img?->id ?? ''));
            $this->saveEntityValue($group, $post, $fReadTime, "{$mins} min read");
            $this->saveEntityValue($group, $post, $fQuote, Str::limit((string) ($post->excerpt ?: $post->meta_description), 200));
        }
    }

    private function addField(AcfFieldGroup $group, string $name, string $label, string $type, int $order, ?array $options = null): AcfField
    {
        return AcfField::create([
            'field_group_id' => $group->id,
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'sort_order' => $order,
            'options' => $options,
        ]);
    }

    private function addSubField(AcfFieldGroup $group, AcfField $parent, string $name, string $label, string $type, int $order, ?array $options = null): AcfField
    {
        return AcfField::create([
            'field_group_id' => $group->id,
            'parent_id' => $parent->id,
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'sort_order' => $order,
            'options' => $options,
        ]);
    }

    private function addOptionValue(AcfFieldGroup $group, string $name, string $label, string $type, mixed $value, int $order, ?array $options = null): AcfField
    {
        $field = $this->addField($group, $name, $label, $type, $order, $options);
        $this->saveOptionValue($field, $value);
        return $field;
    }

    private function saveOptionValue(AcfField $field, mixed $value): void
    {
        AcfFieldValue::updateOrCreate(
            ['entity_type' => 'option', 'entity_id' => 0, 'field_name' => $field->name],
            ['field_id' => $field->id, 'value' => is_array($value) ? json_encode($value) : (string) $value]
        );
    }

    private function addEntityField(AcfFieldGroup $group, $entity, string $name, string $label, string $type, mixed $value, int $order, ?array $options = null): AcfField
    {
        $field = $this->addField($group, $name, $label, $type, $order, $options);
        $this->saveEntityValue($group, $entity, $field, $value);
        return $field;
    }

    private function saveEntityValue(AcfFieldGroup $group, $entity, AcfField $field, mixed $value): void
    {
        AcfFieldValue::updateOrCreate(
            ['entity_type' => get_class($entity), 'entity_id' => $entity->id, 'field_name' => $field->name],
            ['field_id' => $field->id, 'value' => is_array($value) ? json_encode($value) : (string) $value]
        );
    }

    private function extractBetween(string $haystack, string $start, string $end): ?string
    {
        $s = strpos($haystack, $start);
        if ($s === false) {
            return null;
        }
        $e = strpos($haystack, $end, $s);
        if ($e === false) {
            return null;
        }
        return substr($haystack, $s, $e - $s);
    }
}
