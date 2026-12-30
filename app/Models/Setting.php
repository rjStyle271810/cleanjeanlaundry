<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'group',
        'type',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $setting): void {
            self::forgetCacheForKey($setting->key);
        });

        static::deleted(function (self $setting): void {
            self::forgetCacheForKey($setting->key);
        });
    }

    public static function forgetCacheForKey(string $key): void
    {
        Cache::forget(self::cacheKey($key));
        Cache::forget('settings.public');
    }

    private static function cacheKey(string $key): string
    {
        return 'settings.key.' . sha1($key);
    }

    public static function get(string $key, $default = null)
    {
        try {
            $cached = Cache::rememberForever(self::cacheKey($key), function () use ($key) {
                $setting = static::where('key', $key)->first();
                return ['found' => (bool) $setting, 'value' => $setting?->value];
            });

            return $cached['found'] ? $cached['value'] : $default;
        } catch (\Throwable) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        }
    }

    public static function publicSettings(): array
    {
        $defaults = config('site-settings');

        try {
            $saved = Cache::rememberForever('settings.public', function () use ($defaults) {
                return static::whereIn('key', array_keys($defaults))
                    ->pluck('value', 'key')
                    ->filter(fn ($value) => filled($value))
                    ->all();
            });
        } catch (\Throwable) {
            $saved = static::whereIn('key', array_keys($defaults))
                ->pluck('value', 'key')
                ->filter(fn ($value) => filled($value))
                ->all();
        }

        return array_replace($defaults, $saved);
    }

    public static function set(string $key, $value, string $group = 'general', string $type = 'text')
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group, 'type' => $type]
        );
    }
}
