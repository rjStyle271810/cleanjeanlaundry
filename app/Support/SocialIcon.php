<?php

namespace App\Support;

use App\Models\AcfField;

class SocialIcon
{
    private const FA_ALIASES = [
        'facebook' => 'fa-brands fa-facebook-f',
        'linkedin' => 'fa-brands fa-linkedin-in',
        'google_business' => 'fa-brands fa-google',
    ];

    public static function faClass(string $key): string
    {
        $key = trim($key);
        if ($key === '') {
            return 'fa-solid fa-link';
        }
        if (str_contains($key, 'fa-')) {
            return $key;
        }
        if (isset(self::FA_ALIASES[$key])) {
            return self::FA_ALIASES[$key];
        }

        return 'fa-brands fa-' . str_replace('_', '-', $key);
    }

    public static function label(string $key): string
    {
        static $choices = null;
        if ($choices === null) {
            $field = AcfField::where('key', 'field_gs_sf_icon')->first();
            $choices = (array) ($field?->options['choices_parsed'] ?? []);
        }

        return (string) ($choices[$key] ?? ucwords(str_replace('_', ' ', $key)));
    }
}
