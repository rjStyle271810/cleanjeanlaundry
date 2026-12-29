<?php

namespace App\Support;

use App\Models\{AcfField, AcfFieldGroup, AcfFieldValue, Page, Setting};
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\{DB, File};
use Illuminate\Support\Str;
use Masterminds\HTML5;

class CleanJeanFieldSections
{
    private const PAGE_NAMES = [
        'home' => 'Home', 'about-us' => 'About Us', 'services' => 'Services',
        'faq' => 'FAQ', 'blog' => 'Blog', 'contact-us' => 'Contact Us',
        'privacy-policy' => 'Privacy Policy',
    ];

    private const ORIGINAL_HEADINGS = [
        'home' => 'Quality Dry Cleaning Service, Hand-Finished and Elegantly Presented',
        'about-us' => 'Welcome to Clean Jean Laundry!',
        'services' => 'Explore Our Full Suite of Services',
        'faq' => 'Your Laundry Queries, Answered!',
        'blog' => 'Our Latest Blog',
        'contact-us' => 'Get In Touch With Us',
        'privacy-policy' => 'Privacy Policy',
    ];

    private const PAGE_SECTIONS = [
        'mainbanner' => 'Hero Slides', 'homeabout' => 'About Introduction', 'aboutpage' => 'About Introduction',
        'counter' => 'Laundry Statistics', 'discover' => 'Service Call to Action',
        'discount' => 'Discount Offer', 'values' => 'Our Values', 'service' => 'Services',
        'workprocess' => 'How It Works', 'pickup' => 'Pickup Request', 'price' => 'Pricing',
        'whychoose' => 'Why Choose Us', 'partner' => 'Partners', 'testimonial' => 'Testimonials',
        'faq' => 'FAQ Preview', 'faqPage' => 'Questions & Answers', 'blogPage' => 'Blog Listing',
        'contactpage' => 'Pickup Request', 'defaultpage' => 'Policy Content', 'feature' => 'Features',
        'map' => 'Map', 'breadcrumb' => 'Page Banner', 'innerbanner' => 'Page Banner',
    ];

    private const REUSABLE = [
        'Laundry Statistics', 'Service Call to Action', 'How It Works', 'Why Choose Us',
        'Partners', 'Pickup Form', 'Blog Search', 'Accessibility', 'Breadcrumbs',
    ];

    public function organize(): void
    {
        $archive = AcfFieldGroup::firstOrCreate(['key' => 'clean_jean_archived_fields'], [
            'title' => 'Previous Clean Jean Imports', 'is_active' => false,
        ]);
        $general = AcfFieldGroup::firstOrCreate(['key' => 'clean_jean_v2_global'], [
            'title' => 'Shared Content', 'is_active' => true,
            'location_rules' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'general_settings']]],
        ]);
        $general->update(['title' => 'Shared Content']);

        $pages = Page::whereIn('slug', array_keys(self::PAGE_NAMES))->get()->keyBy('id');
        $fields = AcfField::where('name', 'like', 'cj_%')->get()->keyBy('name');
        $options = AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)->pluck('value', 'field_name');
        $pageValues = AcfFieldValue::where('entity_type', Page::class)->whereIn('entity_id', $pages->keys())->get()->groupBy('entity_id');
        $files = [];
        $sharedUsage = [];

        foreach (File::glob(storage_path('app/clean-jean/*.html')) as $path) {
            if (!preg_match('/^(pages|services|blog)-(\d+)\.html$/', basename($path), $match)) {
                continue;
            }
            $page = $match[1] === 'pages' ? $pages->get((int) $match[2]) : null;
            $html = File::get($path);
            if ($page) {
                $html = $this->separatePageName($page, $html);
            }
            $doc = (new HTML5(['disable_html_ns' => true]))->loadHTML($html);
            $values = $page ? ($pageValues->get($page->id) ?? collect())->pluck('value', 'field_name') : collect();
            $slots = [];
            foreach ((new DOMXPath($doc))->query('//body//text()[contains(.,"%%CJ_FIELD_")]|//body//@*[contains(.,"%%CJ_FIELD_")]') as $node) {
                $element = $node instanceof \DOMAttr ? $node->ownerElement : $node->parentNode;
                if (!$element instanceof DOMElement) {
                    continue;
                }
                $attribute = $node instanceof \DOMAttr ? $node->name : '';
                $section = $this->section($element);
                preg_match_all('/%%CJ_FIELD_(\w+)%%/', $node->nodeValue, $matches);
                foreach ($matches[1] as $name) {
                    $field = $fields->get($name) ?? AcfField::where('name', $name)->first();
                    if (!$field || isset($slots[$name])) {
                        continue;
                    }
                    $slot = [
                        'field' => $field, 'section' => $section, 'label' => $this->label($element, $attribute, $field),
                        'global' => $options->has($name), 'fingerprint' => null,
                    ];
                    if ($page && !$slot['global'] && in_array($section, self::REUSABLE, true) && filled($values->get($name))) {
                        $slot['fingerprint'] = sha1(json_encode([$section, $attribute, $field->type, $values->get($name)]));
                        $sharedUsage[$slot['fingerprint']][$page->id] = true;
                    }
                    $slots[$name] = $slot;
                }
            }
            $files[$path] = compact('page', 'html', 'slots', 'values');
        }
        $generalSections = [];
        $pageSections = [];
        foreach ($files as $path => ['page' => $page, 'html' => $html, 'slots' => $slots, 'values' => $values]) {
            $replacements = [];
            foreach ($slots as $name => $slot) {
                ['field' => $field, 'section' => $section, 'label' => $label, 'global' => $global, 'fingerprint' => $fingerprint] = $slot;
                if ($global) {
                    $variant = $field->options['cj_page_variant'] ?? null;
                    $generalSections[$section][$name] ??= [$field, $variant ? $variant.' · '.$label : $label];
                    continue;
                }
                if (!$page) {
                    continue;
                }
                if (in_array($section, self::REUSABLE, true)) {
                    $sameAcrossPages = $fingerprint && count($sharedUsage[$fingerprint]) > 1;
                    $variant = $sameAcrossPages ? null : self::PAGE_NAMES[$page->slug];
                    $key = 'cj_shared_' . ($sameAcrossPages ? $fingerprint : sha1($name));
                    $shared = $general->fields()->firstOrCreate(['name' => $key], [
                        'label' => $label, 'type' => $field->type, 'options' => array_merge($field->options ?? [], ['cj_page_variant' => $variant]),
                    ]);
                    AcfFieldValue::firstOrCreate(['entity_type' => 'option', 'entity_id' => 0, 'field_name' => $key], [
                        'field_id' => $shared->id, 'value' => $values->get($name),
                    ]);
                    $generalSections[$section][$key] ??= [$shared, $variant ? $variant.' · '.$label : $label];
                    $replacements['%%CJ_FIELD_'.$name.'%%'] = '%%CJ_FIELD_'.$key.'%%';
                } else {
                    $pageSections[$page->id][$section][$name] = [$field, $label];
                }
            }
            $files[$path]['html'] = strtr($html, $replacements);
        }

        $listing = AcfFieldGroup::where('key', 'clean_jean_listing_labels')->first();
        foreach ($listing?->fields ?? [] as $field) {
            $generalSections['Listing Buttons'][$field->name] = [$field, $field->name === 'cj_service_more' ? 'Service Details Button' : 'Blog Details Button'];
        }
        foreach ($general->fields()->whereIn('name', ['cj_service_more', 'cj_blog_more'])->get() as $field) {
            $generalSections['Listing Buttons'][$field->name] ??= [$field, $field->label];
        }
        $email = $general->fields()->firstOrCreate(['name' => 'cj_contact_email'], [
            'label' => 'Public Email Address', 'type' => 'email',
        ]);
        AcfFieldValue::firstOrCreate(['entity_type' => 'option', 'entity_id' => 0, 'field_name' => $email->name], [
            'field_id' => $email->id, 'value' => Setting::get('contact_email'),
        ]);
        $generalSections['Contact Details'][$email->name] = [$email, $email->label];

        DB::transaction(function () use ($pages, $general, $archive, $generalSections, $pageSections, $listing) {
            $this->arrange($general, $generalSections, $archive, [
                'Header', 'Footer', 'Contact Details', 'Newsletter', 'Schedule a Service', 'Pickup Form',
                'Breadcrumbs', 'Service Call to Action', 'Laundry Statistics', 'How It Works',
                'Why Choose Us', 'Partners', 'Blog Search', 'Listing Buttons', 'Accessibility',
            ]);
            $listing?->update(['is_active' => false]);
            foreach ($pages as $page) {
                $group = AcfFieldGroup::where('key', 'clean_jean_v3_content_pages_'.$page->id)->firstOrFail();
                $group->update(['title' => 'Page Sections']);
                $this->arrange($group, $pageSections[$page->id] ?? [], $archive);
            }
        });
        foreach ($files as $path => ['html' => $html]) {
            File::put($path, $html);
        }
    }

    private function separatePageName(Page $page, string $html): string
    {
        $name = self::PAGE_NAMES[$page->slug];
        $fieldName = 'cj_page_'.$page->id.'_heading';
        $group = AcfFieldGroup::where('key', 'clean_jean_v3_content_pages_'.$page->id)->firstOrFail();
        $field = AcfField::firstOrCreate(['name' => $fieldName], [
            'field_group_id' => $group->id, 'label' => 'Main Heading', 'type' => 'text',
        ]);
        $page->customFieldValues()->firstOrCreate(['field_name' => $fieldName], [
            'field_id' => $field->id,
            'value' => $page->title === $name ? self::ORIGINAL_HEADINGS[$page->slug] : $page->title,
        ]);
        if ($page->title === self::ORIGINAL_HEADINGS[$page->slug]) {
            $page->update(['title' => $name]);
        }
        return str_replace('%%CJ_HEADING%%', '%%CJ_FIELD_'.$fieldName.'%%', $html);
    }

    private function section(DOMElement $element): string
    {
        $mainSection = null;
        $inFooter = false;
        $inBreadcrumb = false;
        for ($node = $element; $node instanceof DOMElement; $node = $node->parentNode) {
            $classes = preg_split('/\s+/', $node->getAttribute('class'), -1, PREG_SPLIT_NO_EMPTY);
            if (in_array('rj_popupForm', $classes, true)) {
                return 'Schedule a Service';
            }
            if ($node->tagName === 'header') {
                return 'Header';
            }
            if ($node->tagName === 'footer') {
                $inFooter = true;
            }
            if ($node->getAttribute('id') === 'pojo-a11y-toolbar' || array_intersect($classes, ['skip-link', 'pojo-a11y-skip-link', 'pojo-skip-link', 'pojo-skip-content'])) {
                return 'Accessibility';
            }
            if (in_array('widget_newsletterwidget', $classes, true)) {
                return 'Newsletter';
            }
            if ($node->getAttribute('id') === 'searchform' || in_array('widget_search', $classes, true)) {
                return 'Blog Search';
            }
            if ($node->tagName === 'form' && $node->getAttribute('action') === '%%CJ_ACTION_pickup%%') {
                return 'Pickup Form';
            }
            if (in_array('smallbanner_contact_page_footer_top', $classes, true)) {
                return 'Contact Details';
            }
            if (in_array('breadcrumb', $classes, true)) {
                $inBreadcrumb = true;
            }
            if ($node->tagName === 'section' && !$mainSection) {
                $mainSection = array_intersect_key(self::PAGE_SECTIONS, array_flip($classes));
            }
        }
        if ($inFooter) {
            return 'Footer';
        }
        if ($inBreadcrumb) {
            return $element->tagName === 'a' ? 'Breadcrumbs' : 'Page Banner';
        }
        return $mainSection ? reset($mainSection) : 'Page Banner';
    }

    private function label(DOMElement $element, string $attribute, AcfField $field): string
    {
        $input = Str::headline($element->getAttribute('name') ?: $element->getAttribute('id'));
        $classes = $element->getAttribute('class');
        return match ($attribute) {
            'href' => 'Link URL',
            'placeholder' => $input ? $input.' Placeholder' : 'Placeholder',
            'title', 'aria-label' => $input ? $input.' Label' : 'Accessible Label',
            'value' => 'Button Label',
            'data-count' => 'Statistic Value',
            'data-cj-image' => $field->type === 'image' ? 'Image' : $field->label,
            'data-cj-video' => 'Video',
            'data-cj-poster' => 'Video Poster',
            'style' => 'Background Image',
            default => match (true) {
                str_ends_with($field->name, '_heading') => 'Main Heading',
                str_contains($classes, 'sk_ques') => 'Question',
                str_contains($classes, 'sk_ans') => 'Answer',
                preg_match('/^h[1-6]$/', $element->tagName) === 1 || str_contains($classes, 'heading') => 'Heading',
                $element->tagName === 'a' => 'Link Text',
                $element->tagName === 'button' || str_contains($classes, 'popupFormClick') => 'Button Text',
                $element->tagName === 'label' => Str::headline($element->getAttribute('for')).' Label',
                str_contains($classes, 'title') => 'Title',
                $element->tagName === 'p' || $field->type === 'textarea' => 'Paragraph',
                default => 'Text',
            },
        };
    }

    private function arrange(AcfFieldGroup $group, array $sections, AcfFieldGroup $archive, array $order = []): void
    {
        if ($order) {
            $sections = array_replace(array_intersect_key(array_flip($order), $sections), $sections);
        }
        $used = [];
        $position = 0;
        foreach ($sections as $section => $entries) {
            $tab = $group->fields()->firstOrCreate(['name' => 'cj_tab_'.Str::slug($section, '_')], [
                'label' => $section, 'type' => 'tab', 'sort_order' => $position,
            ]);
            $tab->update(['sort_order' => $position++]);
            $used[] = $tab->id;
            $labels = array_count_values(array_column($entries, 1));
            $occurrences = [];
            uasort($entries, fn ($a, $b) => (int) ($b[1] === 'Main Heading') <=> (int) ($a[1] === 'Main Heading'));
            foreach ($entries as [$field, $label]) {
                $occurrences[$label] = ($occurrences[$label] ?? 0) + 1;
                $field->update([
                    'field_group_id' => $group->id,
                    'label' => $labels[$label] > 1 ? $label.' '.$occurrences[$label] : $label,
                    'sort_order' => $position++,
                ]);
                $used[] = $field->id;
            }
        }
        $group->fields()->where('name', 'like', 'cj_%')->whereNotIn('id', $used)->update(['field_group_id' => $archive->id]);
    }
}

