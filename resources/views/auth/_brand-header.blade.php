@php
    $loginLogo = \App\Models\Setting::get('website_logo');
    $loginSiteTitle = \App\Models\Setting::get('site_name', config('app.name'));
    $loginLogoUrl = !empty($loginLogo)
        ? (\Illuminate\Support\Str::startsWith($loginLogo, ['http://', 'https://']) ? $loginLogo : asset($loginLogo))
        : null;
@endphp
@if(!empty($backUrl) || true)
<div class="figma-auth-topbar">
    @if(!empty($backUrl))
        <a href="{{ $backUrl }}" class="figma-back-btn" aria-label="Go back">
            <img src="{{ asset('assets/admin/images/auth/arrow-left.svg') }}" alt="">
        </a>
    @else
        <span class="figma-topbar-spacer d-lg-none" aria-hidden="true"></span>
    @endif

    <a href="{{ url('/') }}" class="figma-mobile-brand" aria-label="{{ $loginSiteTitle }}">
        @if($loginLogoUrl)<img class="figma-brand-logo" src="{{ $loginLogoUrl }}" alt="">@endif
        <span class="figma-brand-name">{{ $loginSiteTitle }}</span>
    </a>

    <span class="figma-topbar-spacer" aria-hidden="true"></span>
</div>
@endif

