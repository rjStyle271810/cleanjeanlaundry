@php
    $cjSearchConsole = option_field('search_console');
    $cjHeadScript = option_field('head_script');
    $cjCustomCss = option_field('custom_css');
@endphp
@if(is_string($cjSearchConsole) && trim($cjSearchConsole) !== '')
{!! $cjSearchConsole !!}
@endif
@if(is_string($cjHeadScript) && trim($cjHeadScript) !== '')
{!! $cjHeadScript !!}
@endif
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="cj-version" content="{{ \App\Support\PageCache::versionToken() }}">
<script type="speculationrules">
{
  "prerender": [{
    "where": {
      "and": [
        { "href_matches": "/*" },
        { "not": { "href_matches": "/admin*" } },
        { "not": { "href_matches": "*\\?*" } }
      ]
    },
    "eagerness": "moderate"
  }],
  "prefetch": [{
    "where": {
      "and": [
        { "href_matches": "/*" },
        { "not": { "href_matches": "/admin*" } },
        { "not": { "href_matches": "*\\?*" } }
      ]
    },
    "eagerness": "conservative"
  }]
}
</script>
@if(\App\Models\Setting::get('search_engine_visibility') !== '1' || !($pageIndex ?? true))
<meta name="robots" content="noindex, nofollow">
@else
<meta name="robots" content="index, follow">
@endif
@if(filled($metaKeywords ?? null))
<meta name="keywords" content="{{ $metaKeywords }}">
@endif
@if(filled($canonicalUrl ?? null))
<link rel="canonical" href="{{ $canonicalUrl }}">
@endif
@if($icon)
<link rel="icon" href="{{ $icon->url }}">
@endif
@php
    $cjSiteName = \App\Models\Setting::get('site_name', 'Clean Jean Laundry');
    $cjCanonical = $canonicalUrl ?? url()->current();
    $cjCompanyInfo = (array) (\App\Models\AcfFieldValue::cachedOptions()->get('company_information')?->formatted_value ?? []);
    $cjSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'LaundryService',
        'name' => $cjSiteName,
        'url' => url('/'),
        'telephone' => trim((string) ($cjCompanyInfo['phone_number'] ?? $cjCompanyInfo['mobile_number'] ?? '')) ?: null,
        'email' => trim((string) ($cjCompanyInfo['email_address'] ?? '')) ?: null,
        'image' => $social['image'] ?? null,
    ]);
@endphp
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $cjSiteName }}">
<meta property="og:url" content="{{ $cjCanonical }}">
@if(filled($social['title'] ?? null))<meta property="og:title" content="{{ $social['title'] }}">@endif
@if(filled($social['description'] ?? null))<meta property="og:description" content="{{ $social['description'] }}">@endif
@if(filled($social['image'] ?? null))<meta property="og:image" content="{{ $social['image'] }}">@endif
@if(in_array($social['card'] ?? null, ['summary', 'summary_large_image'], true))<meta name="twitter:card" content="{{ $social['card'] }}">@endif
@if(filled($social['title'] ?? null))<meta name="twitter:title" content="{{ $social['title'] }}">@endif
@if(filled($social['description'] ?? null))<meta name="twitter:description" content="{{ $social['description'] }}">@endif
@if(filled($social['image'] ?? null))<meta name="twitter:image" content="{{ $social['image'] }}">@endif
<script type="application/ld+json">{!! json_encode($cjSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

{{-- Critical Layout & Icon Stylesheets --}}
@foreach([
    'assets/css/bootstrap.min.css',
    'assets/css/fontawesome.min.css',
    'assets/css/style.css',
    'assets/css/forms.css',
    'assets/css/responsive.css',
] as $cssPath)
<link rel="stylesheet" href="{{ \App\Support\PageCache::assetUrl($cssPath) }}">
@endforeach

{{-- Non-Critical Plugin Stylesheets (Deferred to avoid render-blocking) --}}
@foreach([
    'assets/css/owl.carousel.min.css',
    'assets/css/bootstrap-datetimepicker.min.css',
    'assets/css/jquery-ui.min.css',
    'assets/css/fancybox.min.css',
    'assets/plugins/newsletter/style.css',
    'assets/plugins/rj-whatsapp-chat/build/frontend/css/style.css',
] as $cssPath)
@php($cssVerUrl = \App\Support\PageCache::assetUrl($cssPath))
<link rel="stylesheet" href="{{ $cssVerUrl }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ $cssVerUrl }}"></noscript>
@endforeach

@include('theme.components.accessibility-head')
@if(is_string($cjCustomCss) && trim($cjCustomCss) !== '')
<style>{!! $cjCustomCss !!}</style>
@endif
