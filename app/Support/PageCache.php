<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

class PageCache
{
    public const CONTENT_VERSION_KEY = 'cj.page_cache.content_version';
    public const ASSET_VERSION_KEY = 'cj.page_cache.asset_version';

    public static function contentVersion(): string
    {
        try {
            return (string) Cache::rememberForever(self::CONTENT_VERSION_KEY, fn () => (string) ((int) (microtime(true) * 1000)));
        } catch (\Throwable) {
            return '1';
        }
    }

    public static function assetVersion(): string
    {
        try {
            return (string) Cache::rememberForever(self::ASSET_VERSION_KEY, fn () => (string) ((int) (microtime(true) * 1000)));
        } catch (\Throwable) {
            return '1';
        }
    }

    public static function bumpContentVersion(): string
    {
        $version = (string) ((int) (microtime(true) * 1000));
        try {
            Cache::forever(self::CONTENT_VERSION_KEY, $version);
        } catch (\Throwable) {
        }

        return $version;
    }

    public static function bumpAssetVersion(): string
    {
        $version = (string) ((int) (microtime(true) * 1000));
        try {
            Cache::forever(self::ASSET_VERSION_KEY, $version);
        } catch (\Throwable) {
        }

        return $version;
    }

    public static function clearAll(): void
    {
        self::bumpContentVersion();
        self::bumpAssetVersion();
    }

    public static function versionToken(): string
    {
        return self::contentVersion() . '_' . self::assetVersion();
    }

    public static function assetUrl(string $path): string
    {
        $mtime = file_exists(public_path($path)) ? filemtime(public_path($path)) : 1;

        return asset($path) . '?v=' . $mtime . '.' . self::assetVersion();
    }
}
