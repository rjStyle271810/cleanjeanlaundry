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
    'assets/css/responsive.css',
] as $cssPath)
<link rel="stylesheet" href="{{ asset($cssPath) }}?v={{ file_exists(public_path($cssPath)) ? filemtime(public_path($cssPath)) : 1 }}">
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
@php($cssVer = file_exists(public_path($cssPath)) ? filemtime(public_path($cssPath)) : 1)
<link rel="stylesheet" href="{{ asset($cssPath) }}?v={{ $cssVer }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ asset($cssPath) }}?v={{ $cssVer }}"></noscript>
@endforeach

<style>
.mainbanner { opacity: 1 !important; }
.screen-reader-text{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.cj-notice{position:fixed;z-index:999999;inset:1rem 1rem auto auto;max-width:min(90vw,30rem);padding:1rem 1.5rem;background:#16563f;color:white;border-radius:.5rem}
.cj-notice--error{background:#892628}
.cj-notice--warning{background:#b45309}
</style>

@if(\App\Models\Setting::get('accessibility_tools_enabled', '1') === '1')
<link rel="stylesheet" href="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/css/style.min.css') }}" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="{{ asset('assets/plugins/pojo-accessibility/modules/legacy/assets/css/style.min.css') }}"></noscript>
<style>
#pojo-a11y-toolbar { top: 100px !important; z-index: 100001 !important; }
#pojo-a11y-toolbar .pojo-a11y-toolbar-toggle a,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-toggle a { background-color: #4054b2 !important; color: #ffffff !important; }
#pojo-a11y-toolbar .pojo-a11y-toolbar-overlay,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-overlay,
#pojo-a11y-toolbar .pojo-a11y-toolbar-overlay ul.pojo-a11y-toolbar-items.pojo-a11y-links { border-color: #4054b2 !important; }
#pojo-a11y-toolbar .pojo-a11y-toolbar-overlay,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-overlay { background-color: #ffffff !important; }
#pojo-a11y-toolbar .pojo-a11y-toolbar-overlay ul.pojo-a11y-toolbar-items li.pojo-a11y-toolbar-item a,
#pojo-a11y-toolbar .pojo-a11y-toolbar-overlay p.pojo-a11y-toolbar-title,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-overlay p.pojo-a11y-toolbar-title,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-overlay ul.pojo-a11y-toolbar-items li.pojo-a11y-toolbar-item a:not(.active) {
    background-color: #ffffff !important;
    color: #333333 !important;
    text-decoration: none !important;
}
#pojo-a11y-toolbar .pojo-a11y-toolbar-overlay ul.pojo-a11y-toolbar-items li.pojo-a11y-toolbar-item a.active,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-overlay ul.pojo-a11y-toolbar-items li.pojo-a11y-toolbar-item a.active {
    background-color: #4054b2 !important;
    color: #ffffff !important;
    text-decoration: none !important;
}
@media (max-width: 767px) { #pojo-a11y-toolbar { top: 50px !important; } }
body[class*="pojo-a11y-"] #pojo-a11y-toolbar,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-overlay { font-size: 16px !important; line-height: 1.4 !important; }
body[class*="pojo-a11y-"] #pojo-a11y-toolbar p.pojo-a11y-toolbar-title { font-size: 16px !important; line-height: 2 !important; }
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-item a,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-item a span,
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-text { font-size: 13px !important; line-height: 1.3 !important; }
body[class*="pojo-a11y-"] #pojo-a11y-toolbar .pojo-a11y-toolbar-toggle a { font-size: 32px !important; line-height: 0 !important; }
body:not(.responsive) .responsive_nav { pointer-events: none; visibility: hidden; }
</style>
<script>
(function(){try{var raw=localStorage.getItem('pojo-a11y');if(!raw)return;var d=JSON.parse(raw);if(!d||!d.variables||(d.variables.expires&&d.variables.expires<Date.now()))return;var apply=function(){if(!document.body)return false;var a=d.actions||{};for(var k in a){if(a[k]&&k!=='resize-plus'&&k!=='resize-minus')document.body.classList.add('pojo-a11y-'+k);}if(d.variables.currentFontSize>120)document.body.classList.add('pojo-a11y-resize-font-'+d.variables.currentFontSize);return true;};if(!apply()){var obs=new MutationObserver(function(){if(apply())obs.disconnect();});obs.observe(document.documentElement,{childList:true,subtree:true});}}catch(e){}})();
</script>
@endif
@if(is_string($cjCustomCss) && trim($cjCustomCss) !== '')
<style>{!! $cjCustomCss !!}</style>
@endif
