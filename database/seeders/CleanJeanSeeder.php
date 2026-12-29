<?php

namespace Database\Seeders;

use App\Models\{AcfFieldGroup, AcfOptionsPage, Media, Menu, Page, SectionPost, Service, Setting, User};
use Masterminds\HTML5;
use DOMElement;
use DOMXPath;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{File, Hash};
use Illuminate\Support\Str;

class CleanJeanSeeder extends Seeder
{
    private ?\DOMDocument $sharedMarkup = null;

    private const MENUS = [
        'header-menu-list' => ['Primary navigation', 'header', 'menu'],
        'primary-menu-list' => ['Quick links', 'footer_quick', 'quick-links'],
        'sevice-menu-list' => ['Service links', 'footer_services', 'sevice-links'],
    ];

    public function run(): void
    {
        Setting::firstOrCreate(['key' => 'site_name'], ['value' => 'Clean Jean Laundry', 'group' => 'general']);
        Setting::firstOrCreate(['key' => 'admin_login_path'], ['value' => 'admin/login', 'group' => 'general']);
        Setting::firstOrCreate(['key' => 'search_engine_visibility'], ['value' => '0', 'group' => 'general']);
        User::firstOrCreate(['email' => 'rajibul@eclicksoftwares.in'], [
            'name' => 'Rajibul Seikh', 'username' => 'superadmin', 'role' => 'superadmin', 'status' => 'active',
            'password' => Hash::make((string) env('CLEAN_JEAN_INITIAL_PASSWORD', Str::random(40))),
        ]);
        \App\Support\BuiltinAcfPostTypeSeeder::ensureSeeded();
        AcfOptionsPage::firstOrCreate(['slug' => 'general_settings'], [
            'title' => 'General Settings', 'menu_title' => 'General Settings', 'is_active' => true,
        ]);
        $logo = $this->media('https://cleanjeanlaundry.ie/wp-content/uploads/2024/09/Logo.png', 'Clean Jean Laundry');
        if ($logo) {
            Setting::firstOrCreate(['key' => 'website_logo'], ['value' => $logo->path, 'group' => 'general']);
        }
        \App\Models\BlogCategory::firstOrCreate(['slug' => 'uncategorized'], ['name' => 'Uncategorized']);
        \App\Models\Term::firstOrCreate(['taxonomy' => 'service_category', 'slug' => 'general'], ['name' => 'General']);
        $listingGroup = AcfFieldGroup::firstOrCreate(['key' => 'clean_jean_listing_labels'], [
            'title' => 'Listing Buttons', 'is_active' => true,
            'location_rules' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'general_settings']]],
        ]);
        foreach (['cj_service_more' => 'Learn More', 'cj_blog_more' => 'View Details'] as $name => $value) {
            $field = $listingGroup->fields()->firstOrCreate(['name' => $name], ['label' => $value, 'type' => 'text']);
            \App\Models\AcfFieldValue::firstOrCreate(['entity_type' => 'option', 'entity_id' => 0, 'field_name' => $name], ['field_id' => $field->id, 'value' => $value]);
        }
        File::ensureDirectoryExists(storage_path('app/clean-jean'));
        AcfFieldGroup::where('key', 'clean_jean_global')
            ->orWhereRaw("REGEXP_LIKE(`key`, '^clean_jean_([0-9]+|(pages|blog|services)_[0-9]+|v2_content_(pages|blog|services)_[0-9]+)$')")
            ->update(['is_active' => false]);
        foreach (array_merge(File::files(base_path('html')), File::files(storage_path('app/clean-jean/source'))) as $file) {
            if ($file->getExtension() === 'html') {
                $this->import($file->getPathname(), $file->getBasename('.html'));
            }
        }
        app(\App\Support\CleanJeanFieldSections::class)->organize();
        app(\App\Support\CleanJeanStructuredContent::class)->convert();
    }

    private function import(string $file, string $name): void
    {
        $doc = $this->parse($file);
        $xpath = new DOMXPath($doc);
        $slug = match ($name) {
            'index' => 'home',
            'single-blog', 'single-service' => basename(trim(parse_url($xpath->evaluate('string(//link[@rel="canonical"]/@href)'), PHP_URL_PATH) ?? '', '/')),
            default => $name,
        };
        if ($slug === 'index') {
            $slug = 'home';
        }
        $title = trim($xpath->evaluate('string((//main//h1)[1])')) ?: trim($xpath->evaluate('string(/html/head/title)'));
        $bodyClass = $xpath->evaluate('string(//body/@class)');
        $type = str_contains($bodyClass, 'single-service') ? 'services' : (str_contains($bodyClass, 'single-post') ? 'blog' : 'pages');
        $metaTitle = trim($xpath->evaluate('string(/html/head/title)'));
        $metaDescription = $xpath->evaluate('string(/html/head/meta[@name="description"]/@content)');
        $published = $xpath->evaluate('string(/html/head/meta[@property="article:published_time"]/@content)');
        $featuredImage = $this->media($xpath->evaluate('string(/html/head/meta[@property="og:image"]/@content)'), '');
        $common = ['title' => $title, 'status' => 'published', 'author_id' => User::where('username', 'superadmin')->value('id')];
        $page = match ($type) {
            'services' => Service::firstOrCreate(['slug' => $slug], $common + [
                'short_description' => $metaDescription, 'full_description' => '', 'meta_title' => $metaTitle,
                'meta_description' => $metaDescription,
            ]),
            'blog' => SectionPost::firstOrCreate(['slug' => $slug, 'kind' => 'blog'], $common + [
                'content' => '', 'excerpt' => $metaDescription,
            ]),
            default => Page::firstOrCreate(['slug' => $slug], $common + [
                'meta_title' => $metaTitle, 'meta_description' => $metaDescription, 'template' => 'default',
            ]),
        };
        if ($type !== 'pages' && in_array($name, ['single-blog', 'single-service'], true)) {
            Page::where('slug', $slug)->delete();
        }

        if ($type === 'blog') {
            $updates = [];
            if (!$page->published_at && $published) {
                $updates['published_at'] = \Illuminate\Support\Carbon::parse($published);
            }
            if (!$page->image && $featuredImage) {
                $updates['image'] = $featuredImage->path;
            }
            $page->update($updates);
        }
        if ($type === 'services') {
            $this->seedServiceCard($page);
        }

        foreach ($xpath->query('//noscript|//audio|//embed|//object|//*[@name="robots"]|//link[contains(@rel, "icon")]|//*[@id="wpadminbar"]|//link[@rel="canonical" or @rel="shortlink" or @rel="alternate" or @rel="https://api.w.org/"]|//meta[@property]|//script|//iframe') as $node) {
            $node->parentNode->removeChild($node);
        }
        $shared = $this->sharedMarkup ??= $this->parse(base_path('html/index.html'));
        $sharedXPath = new DOMXPath($shared);
        foreach (['//header[@id="masthead"]', '//footer[contains(@class,"main-footer")]', '//div[contains(concat(" ",normalize-space(@class)," ")," rj_popupForm ")]', '//*[@id="pojo-a11y-toolbar"]'] as $selector) {
            $target = $xpath->query($selector)->item(0);
            $source = $sharedXPath->query($selector)->item(0);
            if ($target && $source) {
                $copy = $doc->importNode($source, true);
                $target->parentNode->replaceChild($copy, $target);
            }
        }
        foreach ($xpath->query('//noscript|//script|//iframe|//*[contains(concat(" ",normalize-space(@class)," ")," logged-in-as ")]|//*[contains(concat(" ",normalize-space(@class)," ")," edit-link ")]') as $node) {
            $node->parentNode?->removeChild($node);
        }
        $body = $xpath->query('//body')->item(0);
        $body->setAttribute('class', str_replace(['logged-in', 'no-js'], '', $body->getAttribute('class')));
        $xpath->query('/html/head/title')->item(0)->textContent = '%%CJ_TITLE%%';
        foreach ($xpath->query('/html/head/meta[@name="description"]') as $node) {
            $node->setAttribute('content', '%%CJ_DESCRIPTION%%');
        }
        foreach (self::MENUS as $id => [$label, $location]) {
            $node = $doc->getElementById($id);
            if ($node) {
                $menu = Menu::firstOrCreate(['location' => $location], ['name' => $label, 'slug' => Str::slug($label), 'is_active' => true]);
                if ($menu->items()->doesntExist()) {
                    $this->importMenu($xpath, $node, $menu);
                }
                $node->parentNode->replaceChild($doc->createTextNode('%%CJ_MENU_' . $location . '%%'), $node);
            }
        }
        foreach ($xpath->query('//a[contains(concat(" ",normalize-space(@class)," ")," custom-logo-link ")]') as $node) {
            $node->parentNode->replaceChild($doc->createTextNode('%%CJ_LOGO%%'), $node);
        }

        if (in_array($slug, ['home', 'services'], true)) {
            $list = $xpath->query('//div[contains(concat(" ",normalize-space(@class)," ")," serviclist ")]')->item(0);
            if ($list) {
                $list->textContent = $slug === 'home' ? '%%CJ_HOME_SERVICES%%' : '%%CJ_SERVICE_ARCHIVE%%';
            }
        }
        if ($slug === 'blog') {
            $list = $xpath->query('//div[contains(concat(" ",normalize-space(@class)," ")," blogList ")]')->item(0);
            if ($list) {
                $list->textContent = '%%CJ_BLOG_ARCHIVE%%';
            }
        }
        foreach ($xpath->query('//a[starts-with(@href,"/cdn-cgi/l/email-protection")]') as $emailLink) {
            $emailLink->parentNode->replaceChild($doc->createTextNode('%%CJ_CONTACT_EMAIL%%'), $emailLink);
        }
        $heading = $xpath->query('(//main//h1)[1]')->item(0);
        if ($heading && $type !== 'services') {
            $heading->textContent = '%%CJ_HEADING%%';
        }


        $groups = [];
        $index = 0;
        $slot = function (DOMElement $node, string $label, string $fieldType, string $value) use (&$groups, &$index, $page, $type, $title, $xpath): string {
            $area = $xpath->evaluate('boolean(ancestor-or-self::header|ancestor-or-self::footer|ancestor-or-self::*[@id="pojo-a11y-toolbar" or contains(concat(" ",normalize-space(@class)," ")," rj_popupForm ")])', $node) ? 'global' : 'page';
            $scope = $area === 'global' ? 'global' : 'content_' . $type . '_' . $page->id;
            ++$index;
            $key = 'cj_' . $scope . '_' . substr(sha1($node->getNodePath() . '|' . $label . '|' . $value), 0, 18);
            if ($area === 'global') {
                $key = 'cj_global_' . substr(sha1(preg_replace('~^.*?/(header|footer)(?:\[\d+\])?(?=/|$)~', '$1', $node->getNodePath()) . '|' . $label . '|' . $value), 0, 18);
            }
            $group = $groups[$area] ??= AcfFieldGroup::firstOrCreate(['key' => ($area === 'global' ? 'clean_jean_v2_' : 'clean_jean_v3_') . $scope], [
                'title' => $area === 'global' ? 'Header, Footer and Accessibility' : $title . ' · Content',
                'location_rules' => $area === 'global'
                    ? [[['param' => 'options_page', 'operator' => '==', 'value' => 'general_settings']]]
                    : [[['param' => 'post_type', 'operator' => '==', 'value' => $type],
                        ['param' => 'page', 'operator' => '==', 'value' => (string) $page->id]]],
                'is_active' => true,
            ]);
            $field = $group->fields()->firstOrCreate(['name' => $key], [
                'label' => Str::limit($label, 100), 'type' => $fieldType, 'sort_order' => $index,
                'options' => $fieldType === 'image' ? ['return_format' => 'id'] : null,
            ]);
            if ($area === 'global') {
                \App\Models\AcfFieldValue::firstOrCreate(['entity_type' => 'option', 'entity_id' => 0, 'field_name' => $key], ['field_id' => $field->id, 'value' => $value]);
            } else {
                $page->customFieldValues()->firstOrCreate(['field_name' => $key], ['field_id' => $field->id, 'value' => $value]);
            }
            return '%%CJ_FIELD_' . $key . '%%';
        };

        foreach ($xpath->query('//video') as $video) {
            $source = $xpath->query('./source', $video)->item(0);
            $videoFile = $this->media($source?->getAttribute('src') ?? $video->getAttribute('src'), '');
            $posterFile = $this->media($video->getAttribute('poster'), '');
            while ($video->firstChild) {
                $video->removeChild($video->firstChild);
            }
            $video->removeAttribute('src');
            $video->removeAttribute('poster');
            $video->setAttribute('preload', 'none');
            $video->setAttribute('data-cj-video', $slot($video, 'Video', 'file', (string) $videoFile?->path));
            $video->setAttribute('data-cj-poster', $slot($video, 'Video poster', 'image', (string) $posterFile?->id));
        }
        foreach ($xpath->query('//body//img') as $node) {
            $alt = trim($node->getAttribute('alt'));
            $source = trim($node->getAttribute('data-src')) ?: trim($node->getAttribute('src'));
            $media = $this->media($source, $alt);
            foreach (['srcset', 'sizes', 'data-src', 'data-srcset', 'data-sizes', 'data-lazyloaded', 'alt'] as $attribute) {
                $node->removeAttribute($attribute);
            }
            $node->removeAttribute('src');
            $node->setAttribute('data-cj-image', $slot($node, 'Image · ' . ($alt ?: basename($source)), 'image', (string) $media?->id));
        }
        foreach ($xpath->query('//body//text()[normalize-space() and not(ancestor::style or ancestor::textarea)]') as $text) {
            if (str_starts_with(trim($text->nodeValue), '%%CJ_')) {
                continue;
            }
            $node = $text->parentNode;
            $value = trim($text->nodeValue);
            $text->nodeValue = str_replace($value, $slot($node, $value, strlen($value) > 130 ? 'textarea' : 'text', $value), $text->nodeValue);
        }
        foreach ($xpath->query('//body//*[@href or @placeholder or @title or @style or @aria-label or @value or @data-count]') as $node) {
            foreach (['href', 'placeholder', 'title', 'aria-label', 'value', 'data-count'] as $attribute) {
                $value = trim($node->getAttribute($attribute));
                if ($value === '' || ($attribute === 'value' && !in_array(strtolower($node->getAttribute('type')), ['submit', 'button'], true))) {
                    continue;
                }
                if ($attribute === 'href' && !in_array($node->tagName, ['a', 'area'], true)) {
                    continue;
                }
                $node->setAttribute($attribute, $slot($node, ucfirst($attribute) . ' · ' . $value, 'text', $value));
            }
            $style = $node->getAttribute('style');
            if (preg_match('~url\([\x27\x22]?([^\x27\x22)]+)~i', $style, $match)) {
                $media = $this->media($match[1], '');
                $token = $slot($node, 'Background · ' . basename($match[1]), 'image', (string) $media?->id);
                $node->setAttribute('style', str_replace($match[1], $token, $style));
            }
        }
        foreach ($xpath->query('//form') as $form) {
            $action = trim($form->getAttribute('action'));
            $key = match (true) {
                str_contains($action, 'wpcf7-f255') => 'pickup',
                str_contains($action, 'wpcf7-f515') => 'schedule',
                str_contains($action, 'action=tnp') => 'newsletter',
                str_contains($action, 'wp-comments-post') => 'comment',
                default => 'search',
            };
            $form->setAttribute('action', '%%CJ_ACTION_' . $key . '%%');
            $form->setAttribute('method', $key === 'search' ? 'get' : 'post');
            $form->removeAttribute('novalidate');
            if ($key !== 'search') {
                $form->insertBefore($doc->createTextNode('%%CJ_CSRF%%'), $form->firstChild);
            }
            foreach ($xpath->query('.//input[@type="hidden"]', $form) as $hidden) {
                $hidden->parentNode->removeChild($hidden);
            }
            foreach ($xpath->query('.//*[@aria-required="true"]', $form) as $input) {
                $input->setAttribute('required', 'required');
            }
        }

        $html = $doc->saveHTML();
        $html = str_replace('https://cleanjeanlaundry.ie/wp-content/themes/clean_jean/assets/', '%%CJ_BASE%%/assets/clean-jean/theme/', $html);
        $html = str_replace('https://cleanjeanlaundry.ie/wp-content/themes/clean_jean/style.css', '%%CJ_BASE%%/assets/clean-jean/theme/style.css', $html);
        $html = str_replace('https://cleanjeanlaundry.ie/wp-content/plugins/', '%%CJ_BASE%%/assets/clean-jean/plugins/', $html);
        $html = str_replace('</body>', '%%CJ_FOOT%%</body>', $html);
        $html = str_replace('</head>', '%%CJ_HEAD%%</head>', $html);
        File::put(storage_path('app/clean-jean/' . $type . '-' . $page->id . '.html'), $html);
    }

    private function parse(string $file): \DOMDocument
    {
        return (new HTML5(['disable_html_ns' => true]))->loadHTML(File::get($file));
    }

    private function seedServiceCard(Service $service): void
    {
        if ($service->image) {
            return;
        }
        $doc = $this->parse(base_path('html/services.html'));
        $xpath = new DOMXPath($doc);
        foreach ($xpath->query('//div[contains(concat(" ",normalize-space(@class)," ")," servicebox ")]') as $order => $card) {
            $url = trim($xpath->evaluate('string(.//a/@href)', $card));
            if (basename(trim(parse_url($url, PHP_URL_PATH) ?? '', '/')) !== $service->slug) {
                continue;
            }
            $image = $xpath->query('.//img', $card)->item(0);
            $media = $image ? $this->media($image->getAttribute('data-src') ?: $image->getAttribute('src'), $image->getAttribute('alt')) : null;
            $service->update([
                'title' => trim($xpath->evaluate('string(.//div[@class="title"])', $card)),
                'short_description' => trim($xpath->evaluate('string(.//div[@class="text"])', $card)),
                'sort_order' => $order,
                'image' => $media?->path,
                'is_trending' => true,
            ]);
            break;
        }
    }

    private function importMenu(DOMXPath $xpath, DOMElement $list, Menu $menu, ?int $parent = null): void
    {
        foreach ($xpath->query('./li[a]', $list) as $order => $row) {
            $link = $xpath->query('./a', $row)->item(0);
            $href = trim($link->getAttribute('href'));
            $url = preg_replace('~^https?://(?:www\.)?cleanjeanlaundry\.ie(?=/|$)~i', '', $href);
            $item = $menu->items()->create([
                'title' => trim($link->textContent), 'url' => $url ?: '/', 'type' => 'custom',
                'parent_id' => $parent, 'sort_order' => $order,
            ]);
            $nested = $xpath->query('./ul', $row)->item(0);
            if ($nested) {
                $this->importMenu($xpath, $nested, $menu, $item->id);
            }
        }
    }

    private function media(string $url, string $alt): ?Media
    {
        $source = rawurldecode(parse_url($url, PHP_URL_PATH) ?? '');
        $path = match (true) {
            str_starts_with($source, '/wp-content/uploads/') => 'uploads/clean-jean/' . substr($source, strlen('/wp-content/uploads/')),
            str_starts_with($source, '/wp-content/themes/clean_jean/assets/') => 'assets/clean-jean/theme/' . substr($source, strlen('/wp-content/themes/clean_jean/assets/')),
            default => null,
        };
        if (!$path || str_contains($path, '..') || !is_file(public_path($path))) {
            return null;
        }
        return Media::firstOrCreate(['path' => $path], [
            'filename' => basename($path), 'original_name' => basename($path),
            'title' => pathinfo($path, PATHINFO_FILENAME), 'alt_text' => $alt,
            'mime_type' => mime_content_type(public_path($path)), 'size' => filesize(public_path($path)), 'disk' => 'public',
        ]);
    }
}










