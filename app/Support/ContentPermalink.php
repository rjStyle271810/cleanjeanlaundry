<?php

namespace App\Support;

use App\Models\Page;
use App\Models\SectionPost;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Term;
use Illuminate\Validation\Rule;

class ContentPermalink
{
    public static function isModuleEnabled(string $module): bool
    {
        return Setting::get("module_enabled_{$module}", '1') === '1';
    }

    public static function isTaxonomyActive(string $taxonomyKey): bool
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('acf_taxonomies')) {
            return true;
        }
        $tax = \App\Models\AcfTaxonomy::where('taxonomy_key', $taxonomyKey)->first();
        return $tax ? (bool) $tax->is_active : true;
    }

    public static function isBlogCategoryEnabled(): bool
    {
        return self::isModuleEnabled('blog') && self::isTaxonomyActive('blog_category') && Setting::get('blog_category_enabled', '1') === '1';
    }

    public static function isBlogTagEnabled(): bool
    {
        return self::isModuleEnabled('blog') && self::isTaxonomyActive('blog_tag') && Setting::get('blog_tag_enabled', '1') === '1';
    }

    public static function isServicesCategoryEnabled(): bool
    {
        return self::isModuleEnabled('services') && self::isTaxonomyActive('service_category') && Setting::get('services_category_enabled', '1') === '1';
    }

    public static function isFaqCategoryEnabled(): bool
    {
        return self::isModuleEnabled('faqs') && self::isTaxonomyActive('faq_category') && Setting::get('faq_category_enabled', '0') === '1';
    }

    public static function isReorderEnabled(string $module): bool
    {
        return Setting::get("module_reorder_{$module}", '0') === '1';
    }

    public static function baseSlug(string $module): string
    {
        $default = $module;

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('acf_post_types')) {
                $ptSlug = \App\Models\AcfPostType::where('post_type_key', $module)->value('base_slug');
                if (filled($ptSlug)) {
                    $clean = \Illuminate\Support\Str::slug((string) $ptSlug);
                    if ($clean !== '') {
                        return $clean;
                    }
                }
            }
            $val = \Illuminate\Support\Str::slug((string) Setting::get("{$module}_url_base", $default));
            return $val !== '' ? $val : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function isPostTypePublic(string $module): bool
    {
        if (!self::isModuleEnabled($module)) {
            return false;
        }
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('acf_post_types')) {
                $pt = \App\Models\AcfPostType::where('post_type_key', $module)->first();
                if ($pt) {
                    return (bool) ($pt->is_active && $pt->is_public && $pt->publicly_queryable);
                }
            }
        } catch (\Throwable) {
        }
        return true;
    }

    public static function customPostUrl(\App\Models\AcfPostType $postType, \App\Models\CustomPostEntry $entry): string
    {
        $base = $postType->effectiveBaseSlug();
        $mode = $postType->url_mode ?: 'post_only';

        if ($mode === 'slug_only') {
            return url($entry->slug);
        }

        if ($mode !== 'post_only' && is_array($entry->categories) && !empty($entry->categories)) {
            $firstTax = $postType->linkedTaxonomies()->first();
            $catSlugs = $firstTax ? (array) ($entry->categories[$firstTax->taxonomy_key] ?? []) : [];
            $firstSlug = reset($catSlugs);
            if ($firstTax && $firstSlug) {
                $term = Term::where('taxonomy', $firstTax->taxonomy_key)->where('slug', $firstSlug)->first();
                if ($term) {
                    $catPath = $mode === 'cat_post' ? $term->slug : self::categoryPathFor($term);
                    return url($base . '/' . $catPath . '/' . $entry->slug);
                }
            }
        }

        return url($base . '/' . $entry->slug);
    }

    public static function urlMode(string $module): string
    {
        $mode = null;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('acf_post_types')) {
                $mode = \App\Models\AcfPostType::where('post_type_key', $module)->value('url_mode');
            }
        } catch (\Throwable) {
        }
        $mode = $mode ?: Setting::get("{$module}_url_mode", 'post_only');
        if ($mode === 'slug_only') {
            return 'slug_only';
        }

        $catEnabled = match ($module) {
            'blog' => self::isBlogCategoryEnabled(),
            'services' => self::isServicesCategoryEnabled(),
            default => true,
        };

        if (!$catEnabled || Setting::get("{$module}_use_category", '0') !== '1') {
            return 'post_only';
        }

        return in_array($mode, ['cat_subcat_post', 'cat_post', 'post_only'], true) ? $mode : 'cat_subcat_post';
    }

    public static function usesCategory(string $module): bool
    {
        return self::urlMode($module) !== 'post_only';
    }

    public static function isUrlVisible(?string $url): bool
    {
        if (!$url || $url === '#') {
            return true;
        }
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($path === '') {
            return true;
        }
        $first = explode('/', $path)[0] ?? '';

        if ($first === self::baseSlug('blog') || $first === 'blog') {
            return self::isModuleEnabled('blog');
        }
        if ($first === self::baseSlug('services') || $first === 'services') {
            return self::isModuleEnabled('services');
        }

        return match ($first) {
            'faqs' => self::isModuleEnabled('faqs'),
            'about', 'our-approach', 'contact', 'privacy' => self::isModuleEnabled('pages'),
            default => true,
        };
    }

    public static function categoryPathFor(Term $term): string
    {
        $segments = [];
        $current = $term;
        $guard = 0;
        while ($current && $guard++ < 10) {
            array_unshift($segments, $current->slug);
            $current = $current->parent_id ? Term::find($current->parent_id) : null;
        }

        return implode('/', $segments);
    }

    public static function homePageId(): ?int
    {
        $id = (int) Setting::get('home_page_id', '');
        return $id > 0 ? $id : null;
    }

    public static function homePage(): ?Page
    {
        $id = self::homePageId();
        if ($id) {
            $page = Page::published()->find($id);
            if ($page) {
                return $page;
            }
        }

        return Page::published()->where('slug', 'home')->first();
    }

    public static function isHomePage(Page $page): bool
    {
        $id = self::homePageId();
        return $id !== null && $id === $page->id;
    }

    public static function url(Page|Service $record): string
    {
        if ($record instanceof Service) {
            $mode = self::urlMode('services');
            if ($mode === 'slug_only') {
                return route('pages.show', $record->slug);
            }
            if ($mode !== 'post_only') {
                $catSlugs = array_filter(array_merge((array) ($record->categories ?? []), [$record->category]));
                $term = !empty($catSlugs)
                    ? Term::where('taxonomy', 'service_category')->whereIn('slug', $catSlugs)->first()
                    : null;
                if ($term) {
                    $catPath = $mode === 'cat_post' ? $term->slug : self::categoryPathFor($term);
                    return route('services.show', $catPath . '/' . $record->slug);
                }
            }

            return route('services.show', $record->slug);
        }

        if (self::isHomePage($record)) {
            return route('home');
        }

        return match ($record->slug) {
            'home' => self::homePageId() === null ? route('home') : route('pages.show', 'home'),
            'accommodation-support' => route('services.accommodation'),
            'cleaning-services' => route('services.cleaning'),
            default => route('pages.show', $record->slug),
        };
    }

    public static function blogUrl(SectionPost $article): string
    {
        $mode = self::urlMode('blog');
        if ($mode === 'slug_only') {
            return route('pages.show', $article->slug);
        }
        if ($mode !== 'post_only') {
            $catSlugs = array_filter((array) ($article->categories ?? []));
            $term = !empty($catSlugs)
                ? Term::where('taxonomy', 'blog_category')->whereIn('slug', $catSlugs)->first()
                : null;
            if ($term) {
                $catPath = $mode === 'cat_post' ? $term->slug : self::categoryPathFor($term);
                return route('blog.show', $catPath . '/' . $article->slug);
            }
        }

        return route('blog.show', $article->slug);
    }

    public static function prefix(Page|Service $record): string
    {
        if ($record instanceof Service && self::urlMode('services') !== 'slug_only') {
            return rtrim(url(self::baseSlug('services')), '/').'/';
        }

        return rtrim(url('/'), '/').'/';
    }

    public static function editableSlug(Page|Service $record): ?string
    {
        return $record instanceof Service && $record->slug === 'cleaning-services' ? 'cleaning' : $record->slug;
    }

    public static function slugRules(Page|Service $record): array
    {
        $table = $record->getTable();
        $reserved = $record instanceof Page
            ? ['home', 'blog', 'admin', 'login', 'register', 'forgot-password', 'banners', 'testimonials', 'services']
            : ($record->slug === 'cleaning-services' ? [] : ['cleaning']);

        return [
            'sometimes', 'required', 'max:191', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            Rule::unique($table, 'slug')->ignore($record->id),
            Rule::unique($table, 'original_slug')->ignore($record->id),
            Rule::notIn(array_diff($reserved, [$record->slug])),
        ];
    }

    public static function preserveOriginal(Page|Service $record, array $values): array
    {
        if ($record instanceof Page && in_array($record->slug, ['home', 'blog', 'services'], true)) {
            unset($values['slug']);
        }

        if ($record instanceof Service && $record->slug === 'cleaning-services' && ($values['slug'] ?? null) === 'cleaning') {
            unset($values['slug']);
        }

        if (isset($values['slug']) && $values['slug'] !== $record->slug) {
            $values['original_slug'] = $record->original_slug ?: $record->slug;
        }

        return $values;
    }
}



