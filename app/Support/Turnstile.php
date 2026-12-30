<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Turnstile
{
    public static ?string $lastError = null;

    public static function isEnabled(): bool
    {
        if (self::isLocalEnvironment()) {
            return false;
        }

        return Setting::get('turnstile_enabled') === '1'
            && filled(self::siteKey())
            && filled(self::secretKey());
    }

    protected static function isLocalEnvironment(): bool
    {
        if (app()->environment('local')) {
            return true;
        }

        $host = strtolower((string) request()->getHost());

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.test');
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
            if (is_string($raw) && str_starts_with($raw, 'eyJ')) {
                Log::warning('Cloudflare Turnstile secret key could not be decrypted with current APP_KEY. Please re-save it in Admin.');
            }
            return trim((string) $raw);
        }
    }

    public static function verify(?string $token, ?string $ip = null): bool
    {
        self::$lastError = null;

        if (!self::isEnabled()) {
            return true;
        }

        if (blank($token)) {
            self::$lastError = 'missing-input-response';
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
                self::$lastError = 'http-' . $response->status();
                Log::warning('Cloudflare Turnstile siteverify HTTP error: ' . $response->status());
                return false;
            }

            $success = (bool) ($response->json('success') ?? false);
            if (!$success) {
                $codes = (array) ($response->json('error-codes') ?? []);
                self::$lastError = implode(',', $codes) ?: 'rejected';
                Log::warning('Cloudflare Turnstile verification rejected', [
                    'error_codes' => $codes,
                ]);
            }

            return $success;
        } catch (\Throwable $e) {
            self::$lastError = 'exception: ' . $e->getMessage();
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
