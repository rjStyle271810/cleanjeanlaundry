<?php

namespace App\Support;

use App\Models\{AcfField, AcfFieldGroup, AcfFieldValue, AcfPostType, Faq, Page};
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Masterminds\HTML5;

class CleanJeanStructuredContent
{
    public function convert(): void
    {
        $archive = AcfFieldGroup::where('key', 'clean_jean_archived_fields')->firstOrFail();
        AcfPostType::where('post_type_key', 'faqs')->where('is_builtin', true)
            ->update(['is_public' => false, 'publicly_queryable' => false]);

        $home = Page::where('slug', 'home')->firstOrFail();
        $faqPage = Page::where('slug', 'faq')->firstOrFail();
        $this->convertFaq($home, $faqPage, $archive);

        foreach (Page::query()->get() as $page) {
            $group = AcfFieldGroup::where('key', 'clean_jean_v3_content_pages_'.$page->id)->first();
            if (!$group) {
                continue;
            }
            $group->update(['title' => $page->title.' Sections']);
            $this->groupSections($group, $page);
        }

        $this->convertHomeRepeaters($home, $archive);

        $general = AcfFieldGroup::where('key', 'clean_jean_v2_global')->firstOrFail();
        $this->addDefaultSeo($general, $home);
        $this->groupSections($general);
        $this->combineSharedLinks($general, $archive);
    }

    private function convertFaq(Page $home, Page $faqPage, AcfFieldGroup $archive): void
    {
        $homePath = storage_path("app/clean-jean/pages-{$home->id}.html");
        $faqPath = storage_path("app/clean-jean/pages-{$faqPage->id}.html");
        $homeHtml = File::get($homePath);
        $faqHtml = File::get($faqPath);
        $homeSectionPattern = '~<section class="faq section">.*?</section>~s';
        $faqListPattern = '~<div class="sk_toggle">.*?(?=<div class=" pagination ")~s';
        if (!preg_match($homeSectionPattern, $homeHtml, $homeSection) || !preg_match($faqListPattern, $faqHtml, $faqList)) {
            return;
        }

        $parser = new HTML5(['disable_html_ns' => true]);
        $homeXPath = new DOMXPath($parser->loadHTML($homeSection[0]));
        $faqXPath = new DOMXPath($parser->loadHTML($faqList[0]));
        $homeValues = $home->customFieldValues()->pluck('value', 'field_name');
        $faqValues = $faqPage->customFieldValues()->pluck('value', 'field_name');
        $trending = $this->faqRows($homeXPath, $homeValues);
        $all = $this->faqRows($faqXPath, $faqValues);
        $normalize = fn (string $question) => preg_replace('/[^\pL\pN]/u', '', Str::lower($question));
        $featuredQuestions = array_map($normalize, array_column($trending, 'question'));
        foreach (collect(array_merge($all, $trending))->unique(fn ($row) => $normalize($row['question']))->values() as $index => $row) {
            Faq::withTrashed()->firstOrCreate(['question' => $row['question']], [
                'answer' => $row['answer'], 'status' => 'published', 'sort_order' => $index,
                'is_trending' => in_array($normalize($row['question']), $featuredQuestions, true),
            ]);
        }

        $group = AcfFieldGroup::where('key', 'clean_jean_v3_content_pages_'.$home->id)->firstOrFail();
        $tab = $group->fields()->where('name', 'cj_tab_faq_preview')->firstOrFail();
        $tab->update(['label' => 'FAQ']);
        $read = fn (string $pattern) => $this->resolveTokens($homeXPath->evaluate($pattern), $homeValues);
        $introNode = $homeXPath->query('(//div[@class="editor-text"])[1]/p')->item(0);
        $intro = '';
        if ($introNode) {
            $intro = $this->resolveTokens($introNode->textContent, $homeValues);
        }
        $this->groupValue($group, $home, 'cj_home_faq', 'Home FAQ Section', $tab->sort_order + 1, [
            'eyebrow' => ['Eyebrow', 'text', $read('string((//div[@class="title"])[1])'), 50],
            'title' => ['Title', 'text', $read('string((//div[@class="heading"])[1])'), 50],
            'content' => ['Content', 'textarea', trim(preg_replace('/\s+/u', ' ', $intro)), 65],
            'image' => ['Image', 'image', $read('string((//img/@data-cj-image)[1])'), 35],
            'button' => ['Button', 'link', [
                'url' => $read('string((//a[contains(@class,"cj-btn-discover")]/@href)[1])'),
                'title' => $read('string((//a[contains(@class,"cj-btn-discover")])[1])'),
                'target' => $read('string((//a[contains(@class,"cj-btn-discover")]/@target)[1])') ?: '_self',
            ], 100],
        ]);

        preg_match_all('/%%CJ_FIELD_(\w+)%%/', $homeSection[0].$faqList[0], $matches);
        AcfField::whereIn('name', $matches[1])->whereHas('group', fn ($query) => $query->whereIn('key', [
            'clean_jean_v3_content_pages_'.$home->id, 'clean_jean_v3_content_pages_'.$faqPage->id,
        ]))->update(['field_group_id' => $archive->id, 'parent_id' => null]);
        File::put($homePath, str_replace($homeSection[0], '%%CJ_HOME_FAQ%%', $homeHtml));
        File::put($faqPath, str_replace($faqList[0], "%%CJ_FAQ_LIST%%\n</div>\n", $faqHtml));
    }

    private function convertHomeRepeaters(Page $home, AcfFieldGroup $archive): void
    {
        $path = storage_path("app/clean-jean/pages-{$home->id}.html");
        $parser = new HTML5(['disable_html_ns' => true]);
        $doc = $parser->loadHTML(File::get($path));
        $xpath = new DOMXPath($doc);
        $definitions = [
            'hero_slides' => ['bannerslider', 'banneritem', 'Hero Slides', [
                'title' => ['Title', 'textarea', './/*[@class="bannerheading"]', 25],
                'content' => ['Content', 'textarea', './/p/strong', 20],
                'note' => ['Note', 'text', '(.//p/text()[normalize-space()])[1]', 15],
                'image' => ['Background Image', 'image', './@style', 20],
                'button' => ['Button', 'link', './/a/@href', 20],
            ]],
            'pricing' => ['productlist', 'productbox', 'Price Items', [
                'title' => ['Title', 'text', './/*[@class="name"]', 45],
                'price' => ['Price', 'text', './/*[@class="cost"]', 20],
                'image' => ['Image', 'image', './/img/@data-cj-image', 35],
            ]],
            'testimonials' => ['testimonial_slider', 'testimonialbox', 'Testimonials', [
                'content' => ['Quote', 'textarea', './/p', 45],
                'title' => ['Name', 'text', './/*[@class="name"]', 20],
                'role' => ['Location', 'text', './/*[@class="role"]', 15],
                'image' => ['Image', 'image', './/img/@data-cj-image', 20],
            ]],
        ];
        $group = AcfFieldGroup::where('key', 'clean_jean_v3_content_pages_'.$home->id)->firstOrFail();
        foreach ($definitions as $key => [$wrapper, $card, $label, $columns]) {
            $list = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," '.$wrapper.' ")]')->item(0);
            if (!$list) {
                continue;
            }
            $cards = $xpath->query('.//*[contains(concat(" ",normalize-space(@class)," ")," '.$card.' ")]', $list);
            if (!$cards->length) {
                continue;
            }
            $tab = $group->fields()->where('name', 'cj_tab_'.$key)->firstOrFail();
            $repeater = $group->fields()->firstOrCreate(['name' => 'cj_home_'.$key], [
                'label' => $label, 'type' => 'repeater', 'sort_order' => $tab->sort_order + 2,
            ]);
            $container = $group->fields()->where('name', 'cj_section_'.$group->id.'_'.$tab->id)->firstOrFail();
            $record = $home->customFieldValues()->where('field_name', $container->name)->firstOrFail();
            $values = (array) $record->formatted_value;
            $obsolete = [];
            $items = [];
            foreach ($cards as $row) {
                $item = [];
                foreach ($columns as $name => [$fieldLabel, $type, $selector, $width]) {
                    $raw = $xpath->evaluate('string('.$selector.')', $row);
                    if ($type === 'link') {
                        preg_match('/%%CJ_FIELD_(\w+)__url%%/', $raw, $match);
                        $item[$name] = $values[$match[1] ?? ''] ?? [];
                    } else {
                        $item[$name] = trim(preg_replace('/\s+/u', ' ', preg_replace_callback(
                            '/%%CJ_FIELD_(\w+)%%/', fn ($match) => (string) ($values[$match[1]] ?? ''), $raw,
                        )));
                        if ($type === 'image') {
                            preg_match('/%%CJ_FIELD_(\w+)%%/', $raw, $match);
                            $item[$name] = $values[$match[1] ?? ''] ?? null;
                        }
                    }
                    $repeater->subFields()->firstOrCreate(['name' => $name], [
                        'field_group_id' => $group->id, 'label' => $fieldLabel, 'type' => $type,
                        'sort_order' => array_search($name, array_keys($columns), true),
                        'options' => $this->fieldOptions($type, $width),
                    ]);
                }
                preg_match_all('/%%CJ_FIELD_(\w+?)(?:__(?:url|target|title))?%%/', $parser->saveHTML($row), $matches);
                $obsolete = array_merge($obsolete, $matches[1]);
                $items[] = $item;
            }
            $this->saveGroup($home, $repeater, $items);
            $container->subFields()->whereIn('name', $obsolete)->update([
                'field_group_id' => $archive->id, 'parent_id' => null,
            ]);
            $remaining = array_diff_key($values, array_flip($obsolete));
            $record->update(['value' => json_encode($remaining, JSON_THROW_ON_ERROR)]);
            if (!$container->subFields()->exists()) {
                $container->update(['field_group_id' => $archive->id]);
            }
            $list->textContent = '%%CJ_HOME_'.Str::upper($key).'%%';
        }
        File::put($path, $parser->saveHTML($doc));
    }

    private function faqRows(DOMXPath $xpath, $values): array
    {
        $rows = [];
        foreach ($xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," sk_box ")]') as $node) {
            $question = $xpath->evaluate('string((.//*[contains(concat(" ",normalize-space(@class)," ")," sk_ques ")]//span)[1])', $node)
                ?: $xpath->evaluate('string(.//*[contains(concat(" ",normalize-space(@class)," ")," sk_ques ")])', $node);
            $answer = $xpath->evaluate('string(.//*[contains(concat(" ",normalize-space(@class)," ")," sk_ans ")])', $node);
            $question = trim($this->resolveTokens($question, $values));
            $answer = trim($this->resolveTokens($answer, $values));
            if ($question !== '' && $answer !== '') {
                $rows[] = compact('question', 'answer');
            }
        }
        return $rows;
    }

    private function resolveTokens(string $text, $values): string
    {
        return preg_replace_callback('/%%CJ_FIELD_(\w+)%%/', fn ($match) => (string) $values->get($match[1]), $text);
    }

    private function addDefaultSeo(AcfFieldGroup $group, Page $home): void
    {
        $position = $group->fields()->max('sort_order') + 1;
        $tab = $group->fields()->firstOrCreate(['name' => 'cj_tab_default_seo'], [
            'type' => 'tab', 'label' => 'Default SEO', 'sort_order' => $position,
        ]);
        $this->groupValue($group, null, 'cj_default_seo', 'Default SEO', $tab->sort_order + 1, [
            'title' => ['Meta Title', 'text', $home->meta_title, 50],
            'twitter_card' => ['Twitter Card', 'select', 'summary_large_image', 50, ['choices' => "summary_large_image : Summary Large Image\nsummary : Summary"]],
            'description' => ['Meta Description', 'textarea', $home->meta_description, 65],
            'image' => ['Social Share Image', 'image', null, 35],
        ]);
    }

    private function groupValue(AcfFieldGroup $group, ?Page $page, string $name, string $label, int $order, array $fields): void
    {
        $container = $group->fields()->firstOrCreate(['name' => $name], [
            'type' => 'group', 'label' => $label, 'sort_order' => $order,
        ]);
        $value = [];
        foreach ($fields as $key => [$title, $type, $initial, $width]) {
            $container->subFields()->firstOrCreate(['name' => $key], [
                'field_group_id' => $group->id, 'type' => $type, 'label' => $title, 'sort_order' => count($value),
                'options' => $this->fieldOptions($type, $width) + ($fields[$key][4] ?? []),
            ]);
            $value[$key] = $initial;
        }
        $this->saveGroup($page, $container, $value);
    }

    private function fieldOptions(string $type, int $width): array
    {
        return ['wrapper' => ['width' => $width]] + ($type === 'image' ? ['return_format' => 'id'] : []);
    }

    private function saveGroup(?Page $page, AcfField $container, array $value): void
    {
        AcfFieldValue::firstOrCreate([
            'entity_type' => $page ? Page::class : 'option', 'entity_id' => $page?->id ?? 0,
            'field_name' => $container->name,
        ], ['field_id' => $container->id, 'value' => json_encode($value, JSON_THROW_ON_ERROR)]);
    }

    private function groupSections(AcfFieldGroup $group, ?Page $page = null): void
    {
        $values = AcfFieldValue::where('entity_type', $page ? Page::class : 'option')
            ->where('entity_id', $page?->id ?? 0)->pluck('value', 'field_name');
        $tabs = [];
        $tab = null;
        foreach ($group->fields()->get() as $field) {
            if ($field->type === 'tab') {
                $tab = $field;
                $tabs[$tab->id] = ['tab' => $tab, 'fields' => []];
            } elseif ($tab && !in_array($field->type, ['group', 'repeater'], true)) {
                $tabs[$tab->id]['fields'][] = $field;
            }
        }
        if ($page) {
            $path = storage_path("app/clean-jean/pages-{$page->id}.html");
            $html = File::get($path);
            $fields = collect($tabs)->flatMap(fn ($section) => $section['fields'])->keyBy('name');
            $links = $this->combinePageLinks($html, $fields, $values);
        } else {
            $links = [];
            $this->moveSocialFields($group, $tabs, $values);
        }

        foreach ($tabs as ['tab' => $tab, 'fields' => $fields]) {
            if (!$fields) {
                continue;
            }
            $container = $group->fields()->firstOrCreate(['name' => 'cj_section_'.$group->id.'_'.$tab->id], [
                'label' => $tab->label, 'type' => 'group', 'sort_order' => $tab->sort_order + 1,
            ]);
            $stored = AcfFieldValue::where('entity_type', $page ? Page::class : 'option')
                ->where('entity_id', $page?->id ?? 0)->where('field_name', $container->name)->first();
            $payload = $stored?->formatted_value ?? [];
            foreach ($fields as $sort => $field) {
                $options = $field->options ?? [];
                $width = match ($field->type) {
                    'textarea', 'link', 'wysiwyg', 'file' => 100,
                    'image' => 33,
                    default => 50,
                };
                $options['wrapper']['width'] = $width;
                $field->update(['parent_id' => $container->id, 'sort_order' => $sort, 'options' => $options]);
                if (isset($links[$field->name])) {
                    $link = $links[$field->name];
                    $field->update(['type' => 'link', 'label' => $link['label'], 'options' => $this->fieldOptions('link', 100)]);
                    $payload[$field->name] ??= $link['value'];
                } elseif (!in_array($field->name, array_column($links, 'text'), true)) {
                    $payload[$field->name] ??= $values->get($field->name);
                } else {
                    $field->update(['parent_id' => null, 'field_group_id' => AcfFieldGroup::where('key', 'clean_jean_archived_fields')->value('id')]);
                }
            }
            if ($stored) {
                $stored->update(['value' => json_encode($payload, JSON_THROW_ON_ERROR)]);
            } else {
                $this->saveGroup($page, $container, $payload);
            }
        }
        if ($page) {
            File::put($path, $html);
        }
    }

    private function combinePageLinks(string &$html, $fields, $values): array
    {
        $links = [];
        $html = preg_replace_callback('~<a\b([^>]*?)href="%%CJ_FIELD_(\w+)%%"([^>]*)>\s*%%CJ_FIELD_(\w+)%%\s*</a>~is',
            function ($match) use (&$links, $fields, $values) {
                [, $before, $url, $after, $text] = $match;
                if (!$fields->has($url) || !$fields->has($text)) {
                    return $match[0];
                }
                $attributes = $before.$after;
                $target = preg_match('/\starget="_blank"/i', $attributes) ? '_blank' : '_self';
                $links[$url] = [
                    'text' => $text,
                    'label' => str_contains($attributes, 'btn') ? 'Button · '.$values->get($text) : 'Link · '.$values->get($text),
                    'value' => ['url' => $values->get($url), 'title' => $values->get($text), 'target' => $target],
                ];
                $attributes = preg_replace('/\s(?:target|rel)="[^"]*"/i', '', $attributes);
                $attributes = $attributes === '' ? ' ' : rtrim($attributes).' ';
                return '<a'.$attributes.'href="%%CJ_FIELD_'.$url.'__url%%" target="%%CJ_FIELD_'.$url.'__target%%" rel="noopener">%%CJ_FIELD_'.$url.'__title%%</a>';
            }, $html);
        return $links;
    }

    private function combineSharedLinks(AcfFieldGroup $group, AcfFieldGroup $archive): void
    {
        $records = AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)
            ->whereHas('field', fn ($query) => $query->where('field_group_id', $group->id))
            ->with('field.subFields')->get()->keyBy('field_name');
        $fields = collect();
        $values = collect();
        foreach ($records as $record) {
            foreach ($record->field->subFields as $child) {
                if ($child->type !== 'link') {
                    $fields[$child->name] = $child;
                    $values[$child->name] = $record->formatted_value[$child->name] ?? null;
                }
            }
        }
        $allLinks = [];
        $referenced = [];
        foreach (File::glob(storage_path('app/clean-jean/*.html')) as $path) {
            if (!preg_match('/^(pages|services|blog)-\d+\.html$/', basename($path))) {
                continue;
            }
            $html = File::get($path);
            $links = $this->combinePageLinks($html, $fields, $values);
            if ($links) {
                File::put($path, $html);
                $allLinks += $links;
            }
            preg_match_all('/%%CJ_FIELD_(\w+)%%/', $html, $matches);
            $referenced += array_fill_keys($matches[1], true);
        }
        foreach ($allLinks as $name => $link) {
            $field = $fields[$name];
            $record = $records->firstWhere('field_id', $field->parent_id);
            $payload = (array) $record->fresh()->formatted_value;
            $payload[$name] = $link['value'];
            $record->update(['value' => json_encode($payload, JSON_THROW_ON_ERROR)]);
            $field->update(['type' => 'link', 'label' => $link['label'], 'options' => $this->fieldOptions('link', 100)]);
            if (!isset($referenced[$link['text']])) {
                $fields[$link['text']]->update(['field_group_id' => $archive->id, 'parent_id' => null]);
            }
        }
    }

    private function moveSocialFields(AcfFieldGroup $group, array &$tabs, $values): void
    {
        $social = $group->fields()->firstOrCreate(['name' => 'cj_tab_social'], [
            'label' => 'Social', 'type' => 'tab', 'sort_order' => $group->fields()->max('sort_order') + 2,
        ]);
        $tabs[$social->id] ??= ['tab' => $social, 'fields' => []];
        foreach ($tabs as $id => &$section) {
            if ($id === $social->id) {
                continue;
            }
            foreach ($section['fields'] as $index => $field) {
                $host = parse_url((string) $values->get($field->name), PHP_URL_HOST);
                if ($host && preg_match('/(?:^|\.)(facebook|instagram|linkedin|youtube)\.com$/i', $host, $match)) {
                    $field->update(['label' => ucfirst($match[1]).' URL', 'type' => 'url']);
                    $tabs[$social->id]['fields'][] = $field;
                    unset($section['fields'][$index]);
                }
            }
        }
    }
}


