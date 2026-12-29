@php
    $loginLogo = \App\Models\Setting::get('website_logo');
    $loginSiteTitle = \App\Models\Setting::get('site_name', 'Sayo Bright Future');
    $loginLogoUrl = !empty($loginLogo)
        ? (\Illuminate\Support\Str::startsWith($loginLogo, ['http://', 'https://']) ? $loginLogo : asset($loginLogo))
        : asset('assets/sayo.svg');
@endphp
<aside class="figma-hero-pane" aria-label="{{ $loginSiteTitle }}">
    <a href="{{ url('/') }}" class="figma-hero-brand">
        <img class="figma-hero-brand-logo" src="{{ $loginLogoUrl }}" alt="{{ $loginSiteTitle }}">
        <span class="figma-hero-brand-name">{{ $loginSiteTitle }}</span>
    </a>

    <div class="figma-hero-stage">
        <div class="figma-hero-illustration-card">
            <img src="{{ $illustration }}" alt="{{ $heroTitle ?? 'Authentication' }}">
        </div>
        <h2 class="figma-hero-title">{{ $heroTitle ?? 'Welcome to Sayo Bright Future' }}</h2>
        <p class="figma-hero-desc">{{ $heroDesc ?? 'Manage your website content, services, media, and enquiries securely from one unified workspace.' }}</p>
    </div>

    <div class="figma-hero-footer">
        <span>{{ $loginSiteTitle }}</span>
        <span>Secure Portal</span>
    </div>
</aside>
