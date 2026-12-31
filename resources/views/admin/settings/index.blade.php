@extends('layouts.admin')

@section('title', 'Settings')
@section('page-title', 'Settings')

@section('content')
@php
    $siteTitle = old('site_name', $generalValues['site_name'] ?? '');
    $siteTagline = old('site_tagline', $generalValues['site_tagline'] ?? '');
    $siteIcon = old('site_icon', $generalValues['site_icon'] ?? '');
    $websiteLogo = old('website_logo', $generalValues['website_logo'] ?? '');
    $adminLoginPath = old('admin_login_path', \App\Models\Setting::get('admin_login_path', 'manage'));
    $searchVisible = old('search_engine_visibility', $generalValues['search_engine_visibility'] ?? '1') === '1';
    $a11yEnabled = old('accessibility_tools_enabled', $generalValues['accessibility_tools_enabled'] ?? '1') === '1';

    $resolveImg = function (?string $path): string {
        if (!$path) return '';
        return \Illuminate\Support\Str::startsWith($path, ['http://', 'https://']) ? $path : asset($path);
    };
    $siteIconUrl = $resolveImg($siteIcon);
    $websiteLogoUrl = $resolveImg($websiteLogo);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Settings</h1>
        <p class="text-muted small mb-0">Configure your website title, tagline, site icon, website logo, and search engine visibility.</p>
    </div>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('home') }}" target="_blank" rel="noopener">
        <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Visit Site
    </a>
</div>

<form method="POST" action="{{ route('admin.settings.update') }}">
    @csrf
    <div class="apex-card">
        <div class="apex-card-header">
            <h6 class="fw-bold m-0">General Settings</h6>
        </div>

        <div class="apex-card-body p-4 d-grid gap-4">
            {{-- Site Title --}}
            <div class="row g-3 align-items-center">
                <div class="col-md-3">
                    <label for="site_name" class="form-label fw-semibold mb-0">Site Title</label>
                </div>
                <div class="col-md-7">
                    <input type="text" class="form-control" id="site_name" name="site_name" value="{{ $siteTitle }}" required>
                </div>
            </div>

            {{-- Tagline --}}
            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label for="site_tagline" class="form-label fw-semibold mb-0">Tagline</label>
                </div>
                <div class="col-md-7">
                    <input type="text" class="form-control" id="site_tagline" name="site_tagline" value="{{ $siteTagline }}">
                    <div class="form-text">In a few words, explain what this site is about.</div>
                </div>
            </div>

            {{-- Site Icon --}}
            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label class="form-label fw-semibold mb-0">Site Icon</label>
                </div>
                <div class="col-md-7">
                    <input type="hidden" name="site_icon" id="site_icon_input" value="{{ $siteIcon }}">
                    <div class="d-inline-flex flex-wrap align-items-center gap-3 p-3 border rounded-3 bg-light-subtle mb-2">
                        <div class="border rounded-2 bg-white d-flex align-items-center justify-content-center overflow-hidden" style="width: 64px; height: 64px;">
                            <img id="site_icon_preview" src="{{ $siteIconUrl }}" alt="Site Icon" class="{{ $siteIconUrl ? '' : 'd-none' }}" style="width: 48px; height: 48px; object-fit: contain;">
                            <i id="site_icon_placeholder" class="fa-solid fa-globe fs-4 text-muted {{ $siteIconUrl ? 'd-none' : '' }}"></i>
                        </div>
                        <div class="rounded-2 px-3 py-2 text-white d-flex align-items-center gap-2" style="background: #1f2428; min-width: 220px;">
                            <img id="site_icon_tab_preview" src="{{ $siteIconUrl }}" alt="" class="{{ $siteIconUrl ? '' : 'd-none' }}" style="width: 16px; height: 16px; object-fit: contain;">
                            <i id="site_icon_tab_placeholder" class="fa-solid fa-globe small text-secondary {{ $siteIconUrl ? 'd-none' : '' }}"></i>
                            <span id="site_icon_title_preview" class="small text-truncate" style="max-width: 180px;">{{ $siteTitle }}</span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <button type="button" class="btn btn-sm btn-outline-brand" id="btnChooseSiteIcon">
                            {{ $siteIcon ? 'Change Site Icon' : 'Select Site Icon' }}
                        </button>
                        <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none {{ $siteIcon ? '' : 'd-none' }}" id="btnRemoveSiteIcon">
                            Remove Site Icon
                        </button>
                    </div>
                    <div class="form-text">The Site Icon is what you see in browser tabs and bookmark bars. It should be square and at least 180 &times; 180 pixels.</div>
                </div>
            </div>

            {{-- Website Logo --}}
            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label class="form-label fw-semibold mb-0">Website Logo</label>
                </div>
                <div class="col-md-7">
                    <input type="hidden" name="website_logo" id="website_logo_input" value="{{ $websiteLogo }}">
                    <div class="border rounded-3 bg-light-subtle p-3 d-inline-flex align-items-center justify-content-center mb-2" style="min-width: 220px; min-height: 76px;">
                        <img id="website_logo_preview"
                             src="{{ $websiteLogoUrl }}"
                             alt="Website Logo"
                             class="{{ $websiteLogoUrl ? '' : 'd-none' }}"
                             style="max-height: 54px; max-width: 220px; object-fit: contain;">
                        <span id="website_logo_text_fallback" class="fw-bold fs-5 text-dark {{ $websiteLogoUrl ? 'd-none' : '' }}">
                            {{ $siteTitle ?: 'Website Name' }}
                        </span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-brand" id="btnChooseWebsiteLogo">
                            {{ $websiteLogo ? 'Change Logo' : 'Select Logo' }}
                        </button>
                        <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none {{ $websiteLogo ? '' : 'd-none' }}" id="btnRemoveWebsiteLogo">
                            Remove Logo
                        </button>
                    </div>
                    <div class="form-text">If no logo is uploaded, your Site Title will be displayed as the text logo.</div>
                </div>
            </div>

            {{-- Homepage Selection (Superadmin Only) --}}
            @if(auth()->user()?->isSuperAdmin())
            @php
                $homePageId = (string) old('home_page_id', \App\Models\Setting::get('home_page_id', ''));
                $allPagesList = \App\Models\Page::withoutTrashed()->orderBy('title')->get(['id', 'title']);
            @endphp
            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label for="home_page_id" class="form-label fw-semibold mb-0">Homepage</label>
                </div>
                <div class="col-md-7">
                    <select class="form-select" id="home_page_id" name="home_page_id">
                        <option value="">-- Default --</option>
                        @foreach($allPagesList as $p)
                            <option value="{{ $p->id }}" @selected($homePageId === (string) $p->id)>{{ $p->title }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Select which page opens at the site root (<code>{{ url('/') }}</code>). The selected page's own slug URL will automatically redirect to the homepage.</div>
                </div>
            </div>
            @endif

            {{-- Search Engine Visibility --}}
            <div class="row g-3 align-items-start">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Search engine visibility</label>
                </div>
                <div class="col-md-7">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="search_engine_visibility" name="search_engine_visibility" value="1" @checked($searchVisible)>
                        <label class="form-check-label fw-semibold" for="search_engine_visibility">
                            Allow search engines to index this site
                        </label>
                    </div>
                    <div class="form-text">Uncheck to add <code>noindex, nofollow</code> and discourage search engines from indexing this site. It is up to search engines to honor this request.</div>
                </div>
            </div>

            {{-- Accessibility Tools --}}
            <div class="row g-3 align-items-start">
                <div class="col-md-3">
                    <label class="form-label fw-semibold mb-0">Accessibility Tools</label>
                </div>
                <div class="col-md-7">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="accessibility_tools_enabled" name="accessibility_tools_enabled" value="1" @checked($a11yEnabled)>
                        <label class="form-check-label fw-semibold" for="accessibility_tools_enabled">
                            Enable Accessibility Tools toolbar on the website
                        </label>
                    </div>
                    <div class="form-text">Show the floating Accessibility Tools widget (text size, contrast, grayscale, readable font) on the frontend.</div>
                </div>
            </div>

            {{-- Admin Login URL (Superadmin Only) --}}
            @if(auth()->user()?->isSuperAdmin())
            <div class="row g-3 align-items-start">
                <div class="col-md-3 pt-md-2">
                    <label for="admin_login_path" class="form-label fw-semibold mb-0">Admin Login URL</label>
                </div>
                <div class="col-md-7">
                    <div class="input-group">
                        <span class="input-group-text">{{ rtrim(url('/'), '/') }}/</span>
                        <input type="text" class="form-control font-monospace" id="admin_login_path" name="admin_login_path"
                               value="{{ $adminLoginPath }}" placeholder="manage" pattern="[a-z0-9-]+(/[a-z0-9-]+)*">
                    </div>
                    <div class="form-text">Customize the admin login path (lowercase letters, numbers, hyphens, and <code>/</code>). Default: <code>manage</code>.</div>
                </div>
            </div>
            @endif

            <div class="pt-3 border-top d-flex justify-content-end">
                <button type="submit" class="btn btn-brand px-4">Save Changes</button>
            </div>
        </div>
    </div>
</form>

@include('admin.media.modal')

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const titleInput = document.getElementById('site_name');
    const tabTitlePreview = document.getElementById('site_icon_title_preview');
    const logoTextFallback = document.getElementById('website_logo_text_fallback');
    titleInput?.addEventListener('input', () => {
        const val = titleInput.value || 'Website Name';
        if (tabTitlePreview) tabTitlePreview.textContent = val;
        if (logoTextFallback) logoTextFallback.textContent = val;
    });

    const iconInput = document.getElementById('site_icon_input');
    const iconPreview = document.getElementById('site_icon_preview');
    const iconPlaceholder = document.getElementById('site_icon_placeholder');
    const iconTabPreview = document.getElementById('site_icon_tab_preview');
    const iconTabPlaceholder = document.getElementById('site_icon_tab_placeholder');
    const chooseIconBtn = document.getElementById('btnChooseSiteIcon');
    const removeIconBtn = document.getElementById('btnRemoveSiteIcon');

    function syncIconUi() {
        const hasVal = Boolean(iconInput && iconInput.value.trim());
        iconPreview?.classList.toggle('d-none', !hasVal);
        iconPlaceholder?.classList.toggle('d-none', hasVal);
        iconTabPreview?.classList.toggle('d-none', !hasVal);
        iconTabPlaceholder?.classList.toggle('d-none', hasVal);
        removeIconBtn?.classList.toggle('d-none', !hasVal);
        if (chooseIconBtn) chooseIconBtn.textContent = hasVal ? 'Change Site Icon' : 'Select Site Icon';
        if (hasVal && iconTabPreview && iconPreview) iconTabPreview.src = iconPreview.src;
    }

    chooseIconBtn?.addEventListener('click', () => {
        if (typeof window.openMediaPicker === 'function') {
            window.openMediaPicker('site_icon_input', 'site_icon_preview');
        }
    });
    iconInput?.addEventListener('change', syncIconUi);
    removeIconBtn?.addEventListener('click', () => {
        iconInput.value = '';
        if (iconPreview) iconPreview.src = '';
        if (iconTabPreview) iconTabPreview.src = '';
        syncIconUi();
    });

    const logoInput = document.getElementById('website_logo_input');
    const logoPreview = document.getElementById('website_logo_preview');
    const chooseLogoBtn = document.getElementById('btnChooseWebsiteLogo');
    const removeLogoBtn = document.getElementById('btnRemoveWebsiteLogo');

    function syncLogoUi() {
        const hasVal = Boolean(logoInput && logoInput.value.trim());
        logoPreview?.classList.toggle('d-none', !hasVal);
        logoTextFallback?.classList.toggle('d-none', hasVal);
        removeLogoBtn?.classList.toggle('d-none', !hasVal);
        if (chooseLogoBtn) chooseLogoBtn.textContent = hasVal ? 'Change Logo' : 'Select Logo';
    }

    chooseLogoBtn?.addEventListener('click', () => {
        if (typeof window.openMediaPicker === 'function') {
            window.openMediaPicker('website_logo_input', 'website_logo_preview');
        }
    });
    logoInput?.addEventListener('change', syncLogoUi);
    removeLogoBtn?.addEventListener('click', () => {
        logoInput.value = '';
        if (logoPreview) logoPreview.src = '';
        syncLogoUi();
    });
});
</script>
@endpush
@endsection
