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

    public static function isBlogCategoryEnabled(): bool
    {
        return self::isModuleEnabled('blog') && Setting::get('blog_category_enabled', '1') === '1';
    }

    public static function isBlogTagEnabled(): bool
    {
        return self::isModuleEnabled('blog') && Setting::get('blog_tag_enabled', '1') === '1';
    }

    public static function isServicesCategoryEnabled(): bool
    {
        return self::isModuleEnabled('services') && Setting::get('services_category_enabled', '1') === '1';
    }

    public static function isFaqCategoryEnabled(): bool
    {
        return self::isModuleEnabled('faqs') && Setting::get('faq_category_enabled', '0') === '1';
    }

    public static function isReorderEnabled(string $module): bool
    {
        return Setting::get("module_reorder_{$module}", '0') === '1';
    }

    public static function baseSlug(string $module): string
    {
        $default = $module;

        try {
            $val = \Illuminate\Support\Str::slug((string) Setting::get("{$module}_url_base", $default));
            return $val !== '' ? $val : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function urlMode(string $module): string
    {
        $catEnabled = match ($module) {
            'blog' => self::isBlogCategoryEnabled(),
            'services' => self::isServicesCategoryEnabled(),
            default => true,
        };

        if (!$catEnabled || Setting::get("{$module}_use_category", '0') !== '1') {
            return 'post_only';
        }

        $mode = Setting::get("{$module}_url_mode", 'cat_subcat_post');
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

    public static function url(Page|Service $record): string
    {
        if ($record instanceof Service) {
            $mode = self::urlMode('services');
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

            return $record->slug === 'cleaning-services'
                ? route('services.cleaning') : route('services.show', $record->slug);
        }

        return match ($record->slug) {
            'home' => route('home'),
            'accommodation-support' => route('services.accommodation'),
            'cleaning-services' => route('services.cleaning'),
            default => route('pages.show', $record->slug),
        };
    }

    public static function blogUrl(SectionPost $article): string
    {
        $mode = self::urlMode('blog');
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
        return rtrim(url($record instanceof Service ? 'services' : '/'), '/').'/';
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



