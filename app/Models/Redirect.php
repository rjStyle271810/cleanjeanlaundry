<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Redirect extends Model
{
    public const CACHE_KEY = 'redirects.active';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
    protected $fillable = [
        'source_path',
        'target_url',
        'status_code',
        'is_active',
        'hits',
        'sort_order',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'is_active' => 'boolean',
        'hits' => 'integer',
        'sort_order' => 'integer',
    ];

    public static function normalizeSourcePath(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '/';
        }

        if (preg_match('#^https?://#i', $raw)) {
            $parsed = parse_url($raw, PHP_URL_PATH) ?: '/';
            $raw = $parsed;
        }

        $path = '/' . ltrim($raw, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return strtolower($path);
    }

    public static function normalizeTargetUrl(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '/';
        }

        if (preg_match('#^https?://#i', $raw)) {
            return $raw;
        }

        return '/' . ltrim($raw, '/');
    }
}
