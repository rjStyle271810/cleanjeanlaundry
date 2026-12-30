<?php

namespace App\Support;

use App\Models\AcfFieldValue;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Setting;
use Illuminate\Support\Collection;

class ThemeChrome
{
    public static function resolveLink(?string $link): string
    {
        $link = trim((string) $link);
        if ($link === '' || preg_match('/[\x00-\x20\\\\]/', $link)) {
            return '';
        }
        if (str_starts_with($link, '#')) {
            return $link;
        }
        $link = preg_replace('~^https?://(?:www\.)?cleanjeanlaundry\.ie(?=/|$)~i', '', $link);
        $appUrl = rtrim(url('/'), '/');
        if (str_starts_with($link, $appUrl . '/')) {
            return $link;
        }
        if ($link === '' || (str_starts_with($link, '/') && !str_starts_with($link, '//'))) {
            $link = preg_replace('~^/wp-content/uploads/~', '/uploads/clean-jean/', $link);
            return url($link);
        }
        return preg_match('~^(?:https?://|mailto:|tel:)~i', $link) ? $link : '';
    }

    public static function resolveBannerImageUrl(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }
        if (ctype_digit((string) $value)) {
            return Media::find((int) $value)?->url;
        }
        $str = trim((string) $value);
        if ($str === '') {
            return null;
        }
        if (str_starts_with($str, 'http://') || str_starts_with($str, 'https://') || str_starts_with($str, '/')) {
            return $str;
        }
        return asset($str);
    }

    public static function resolveCanonicalUrl(?string $customCanonical): string
    {
        $base = filled($customCanonical) ? trim((string) $customCanonical) : url()->current();
        $pageNum = request()->integer('page', 1);
        if ($pageNum > 1) {
            $sep = str_contains($base, '?') ? '&' : '?';
            return str_contains($base, 'page=') ? $base : ($base . $sep . 'page=' . $pageNum);
        }
        return $base;
    }

    public static function buildChrome(?Collection $options = null): array
    {
        $logoPath = Setting::get('website_logo');
        $logo = $logoPath ? Media::where('path', $logoPath)->first() : null;
        $title = Setting::get('site_name', 'Clean Jean Laundry');
        $brand = $logo
            ? '<img class="custom-logo" width="145" height="82" src="' . e($logo->url) . '" alt="' . e($logo->alt_text ?: $logo->title) . '">'
            : e($title);
        $iconPath = Setting::get('site_icon');
        $icon = $iconPath ? Media::where('path', $iconPath)->first() : null;
        $logoHtml = '<a class="custom-logo-link" href="' . e(route('home')) . '">' . $brand . '</a>';

        $menuHtml = [];
        $menuNames = [];
        foreach ([
            'header' => ['header-menu-list', 'menu'],
            'footer_quick' => ['primary-menu-list', 'quick-links'],
            'footer_services' => ['sevice-menu-list', 'sevice-links'],
        ] as $location => [$id, $class]) {
            $menu = Menu::byLocation($location);
            $menuNames[$location] = $menu?->name;
            $menuHtml[$location] = $menu ? view('theme.menu', [
                'rows' => $menu->items()->get()->groupBy('parent_id'),
                'id' => $id,
                'class' => $class,
                'parent' => null,
                'resolve' => self::resolveLink(...),
            ])->render() : '';
        }

        $options ??= AcfFieldValue::cachedOptions();

        $chrome = self::renderDynamicChrome(
            $logoHtml,
            $menuHtml['header'],
            $menuHtml['footer_quick'],
            $menuHtml['footer_services'],
            $options,
            $menuNames['footer_quick'] ?? null,
            $menuNames['footer_services'] ?? null
        );

        return [
            'siteName' => $title,
            'icon' => $icon,
            'headerHtml' => $chrome['header'],
            'footerHtml' => $chrome['footer'],
        ];
    }

    public static function renderDynamicChrome(
        string $logoHtml,
        string $headerMenuHtml,
        string $footerQuickHtml,
        string $footerServicesHtml,
        $options,
        ?string $footerQuickTitle = null,
        ?string $footerServicesTitle = null
    ): array
    {
        $headerSection = (array) ($options->get('header_section')?->formatted_value ?? []);
        $companyInfo = (array) ($options->get('company_information')?->formatted_value ?? []);
        $socialSection = (array) ($options->get('social_section')?->formatted_value ?? []);
        $socialFollow = (array) ($socialSection['social_follow'] ?? []);
        $newsletterSection = (array) ($options->get('newsletter_section')?->formatted_value ?? []);

        return [
            'header' => view('theme.header', [
                'logoHtml' => $logoHtml,
                'headerMenuHtml' => $headerMenuHtml,
                'headerSection' => $headerSection,
                'resolveLink' => self::resolveLink(...),
            ])->render(),
            'footer' => view('theme.footer', [
                'companyInfo' => $companyInfo,
                'socialFollow' => $socialFollow,
                'newsletterSection' => $newsletterSection,
                'footerQuickHtml' => $footerQuickHtml,
                'footerServicesHtml' => $footerServicesHtml,
                'footerQuickTitle' => $footerQuickTitle,
                'footerServicesTitle' => $footerServicesTitle,
            ])->render(),
        ];
    }
}
