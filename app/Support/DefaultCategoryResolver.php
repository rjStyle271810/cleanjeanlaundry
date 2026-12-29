<?php

namespace App\Support;

use App\Models\BlogCategory;
use App\Models\FaqCategory;
use App\Models\Setting;
use App\Models\Term;

class DefaultCategoryResolver
{
    public static function get(string $taxonomyKey)
    {
        $savedId = (int) Setting::get("default_category_{$taxonomyKey}", 0);

        $query = self::queryFor($taxonomyKey);
        if (!$query) {
            return null;
        }

        if ($savedId > 0) {
            $found = (clone $query)->where('id', $savedId)->first();
            if ($found) {
                return $found;
            }
        }

        $fallback = (clone $query)
            ->orderByRaw("CASE WHEN slug IN ('uncategorized', 'general', 'general-support') THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        if ($fallback) {
            Setting::set("default_category_{$taxonomyKey}", (string) $fallback->id, 'taxonomy_defaults');
        }

        return $fallback;
    }

    public static function set(string $taxonomyKey, int $id): void
    {
        $query = self::queryFor($taxonomyKey);
        if (!$query) {
            return;
        }
        $exists = (clone $query)->where('id', $id)->exists();
        if ($exists) {
            Setting::set("default_category_{$taxonomyKey}", (string) $id, 'taxonomy_defaults');
        }
    }

    public static function isDefault(string $taxonomyKey, int $id): bool
    {
        $default = self::get($taxonomyKey);
        return $default !== null && (int) $default->id === $id;
    }

    public static function defaultSlug(string $taxonomyKey): ?string
    {
        return self::get($taxonomyKey)?->slug;
    }

    public static function defaultId(string $taxonomyKey): ?int
    {
        $id = self::get($taxonomyKey)?->id;
        return $id ? (int) $id : null;
    }

    private static function queryFor(string $taxonomyKey)
    {
        return match ($taxonomyKey) {
            'blog_category' => BlogCategory::query(),
            'faq_category' => FaqCategory::query(),
            default => Term::where('taxonomy', $taxonomyKey),
        };
    }
}

