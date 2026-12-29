<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Turnstile
{
    public static function isEnabled(): bool
    {
        return Setting::get('turnstile_enabled') === '1'
            && filled(self::siteKey())
            && filled(self::secretKey());
    }

    public static function siteKey(): string
    {
        return trim((string) Setting::get('turnstile_site_key', ''));
    }

    public static function secretKey(): string
    {
        $raw = Setting::get('turnstile_secret_key');
        if (blank($raw)) {
            return '';
        }

        try {
            return trim((string) decrypt($raw));
        } catch (\Throwable) {
            return trim((string) $raw);
        }
    }

    public static function verify(?string $token, ?string $ip = null): bool
    {
        if (!self::isEnabled()) {
            return true;
        }

        if (blank($token)) {
            return false;
        }

        try {
            $payload = [
                'secret' => self::secretKey(),
                'response' => $token,
            ];
            if (filled($ip)) {
                $payload['remoteip'] = $ip;
            }

            $response = Http::asForm()
                ->timeout(8)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', $payload);

            if (!$response->successful()) {
                return false;
            }

            return (bool) ($response->json('success') ?? false);
        } catch (\Throwable $e) {
            Log::warning('Cloudflare Turnstile verification error: ' . $e->getMessage());
            return false;
        }
    }

    public static function widgetHtml(string $extraClass = ''): string
    {
        if (!self::isEnabled()) {
            return '';
        }

        $class = trim('cf-turnstile ' . $extraClass);
        return '<div class="' . e($class) . '" data-sitekey="' . e(self::siteKey()) . '"></div>';
    }

    public static function scriptTag(): string
    {
        if (!self::isEnabled()) {
            return '';
        }

        return '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }
}
