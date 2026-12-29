@extends('layouts.admin')

@section('title', 'Website Modules')
@section('page-title', 'Website Modules')

@section('content')
<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold m-0"><i class="fa-solid fa-sitemap me-2"></i>Website Module Visibility (Superadmin Only)</h6>
            <small class="text-muted">Checked modules are visible in the sidebar and accessible; unchecked modules are hidden and return 404 on the frontend. URL slugs &amp; permalink structures are managed in <a href="{{ route('admin.acf.post-types.index') }}">ACF → Post Types</a>. Click <strong>Save Website Module Settings</strong> to apply changes.</small>
        </div>
        <a href="{{ route('admin.modules.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> User Access
        </a>
    </div>

    <form method="POST" action="{{ route('admin.modules.website.update') }}" id="websiteModulesForm" class="p-4">
        @csrf
        <div class="row g-3">
            @foreach($websiteModules as $modKey => $mod)
                @php
                    $isEnabled = ($settings["module_enabled_{$modKey}"] ?? '1') === '1';
                    $hasCatToggle = !empty($mod['has_category_toggle']);
                    $hasCatOnly = !empty($mod['has_category_only']);
                    $catEnabledKey = $mod['cat_enabled_key'] ?? '';
                    $catEnabledDefault = $mod['cat_enabled_default'] ?? '1';
                    $catFeatureEnabled = ($catEnabledKey !== '') && (($settings[$catEnabledKey] ?? $catEnabledDefault) === '1');
                    $hasTagToggle = !empty($mod['has_tag_toggle']);
                    $tagEnabledKey = $mod['tag_enabled_key'] ?? '';
                    $tagEnabledDefault = $mod['tag_enabled_default'] ?? '1';
                    $tagFeatureEnabled = ($tagEnabledKey !== '') && (($settings[$tagEnabledKey] ?? $tagEnabledDefault) === '1');
                    $hasDupToggle = !empty($mod['has_duplicate_toggle']);
                    $dupEnabled = $hasDupToggle && (($settings["module_duplicate_{$modKey}"] ?? '0') === '1');
                    $catKey = $mod['cat_key'] ?? '';
                    $catUrlEnabled = $hasCatToggle && (($settings[$catKey] ?? '0') === '1');
                    $prefix = $settings["{$modKey}_url_base"] ?? ($mod['prefix'] ?? $modKey);
                    $urlMode = $settings["{$modKey}_url_mode"] ?? ($catUrlEnabled ? 'cat_subcat_post' : 'post_only');
                @endphp
                <div class="col-md-6 col-xl-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0 mt-1"
                                          style="width: 34px; height: 34px; background: rgba(255, 63, 108, 0.08); color: var(--brand-ink, #ff3f6c);">
                                        <i class="{{ str_contains($mod['icon'], ' ') ? $mod['icon'] : 'fa-solid ' . $mod['icon'] }}"></i>
                                    </span>
                                    <div>
                                        <h6 class="fw-bold mb-0">{{ $mod['label'] }}</h6>
                                        <small class="text-muted">{{ $mod['desc'] }}</small>
                                    </div>
                                </div>
                                <div class="form-check form-switch m-0 flex-shrink-0">
                                    <input class="form-check-input auto-save-module" type="checkbox" role="switch"
                                           id="module_enabled_{{ $modKey }}"
                                           name="module_enabled_{{ $modKey }}" value="1"
                                           @checked($isEnabled)>
                                </div>
                            </div>

                            @if($hasCatToggle || $hasCatOnly || $hasTagToggle || $hasDupToggle || !empty($mod['has_reorder_toggle']) || !empty($mod['has_banner_content_toggle']) || !empty($mod['custom_taxonomies']))
                                <div class="mt-3 pt-2 border-top d-flex flex-column gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        @foreach(($mod['custom_taxonomies'] ?? []) as $ct)
                                            <label for="{{ $ct['setting_key'] }}" class="d-inline-flex align-items-center gap-2 small fw-semibold mb-0 bg-white border rounded-2 px-2 py-1" style="cursor: pointer;">
                                                <input class="form-check-input m-0 auto-save-module" type="checkbox"
                                                       id="{{ $ct['setting_key'] }}" name="{{ $ct['setting_key'] }}" value="1"
                                                       @checked(($settings[$ct['setting_key']] ?? '1') === '1')>
                                                <span>{{ $ct['label'] }}</span>
                                            </label>
                                        @endforeach
                                        @if($catEnabledKey !== '')
                                            <label for="{{ $catEnabledKey }}" class="d-inline-flex align-items-center gap-2 small fw-semibold mb-0 bg-white border rounded-2 px-2 py-1" style="cursor: pointer;">
                                                <input class="form-check-input m-0 auto-save-module" type="checkbox"
                                                       id="{{ $catEnabledKey }}" name="{{ $catEnabledKey }}" value="1"
                                                       @checked($catFeatureEnabled)>
                                                <span>Category</span>
                                            </label>
                                        @endif

                                        @if($hasTagToggle && $tagEnabledKey !== '')
                                            <label for="{{ $tagEnabledKey }}" class="d-inline-flex align-items-center gap-2 small fw-semibold mb-0 bg-white border rounded-2 px-2 py-1" style="cursor: pointer;">
                                                <input class="form-check-input m-0 auto-save-module" type="checkbox"
                                                       id="{{ $tagEnabledKey }}" name="{{ $tagEnabledKey }}" value="1"
                                                       @checked($tagFeatureEnabled)>
                                                <span>Tags</span>
                                            </label>
                                        @endif

                                        @if($hasDupToggle)
                                            <label for="module_duplicate_{{ $modKey }}" class="d-inline-flex align-items-center gap-2 small fw-semibold mb-0 bg-white border rounded-2 px-2 py-1" style="cursor: pointer;">
                                                <input class="form-check-input m-0 auto-save-module" type="checkbox"
                                                       id="module_duplicate_{{ $modKey }}" name="module_duplicate_{{ $modKey }}" value="1"
                                                       @checked($dupEnabled)>
                                                <span>Duplicate</span>
                                            </label>
                                        @endif

                                        @if(!empty($mod['has_reorder_toggle']))
                                            <label for="module_reorder_{{ $modKey }}" class="d-inline-flex align-items-center gap-2 small fw-semibold mb-0 bg-white border rounded-2 px-2 py-1" style="cursor: pointer;">
                                                <input class="form-check-input m-0 auto-save-module" type="checkbox"
                                                       id="module_reorder_{{ $modKey }}" name="module_reorder_{{ $modKey }}" value="1"
                                                       @checked(($settings['module_reorder_' . $modKey] ?? '0') === '1')>
                                                <span>Drag Reorder</span>
                                            </label>
                                        @endif

                                        @if(!empty($mod['has_banner_content_toggle']))
                                            <label for="module_banner_content_{{ $modKey }}" class="d-inline-flex align-items-center gap-2 small fw-semibold mb-0 bg-white border rounded-2 px-2 py-1" style="cursor: pointer;">
                                                <input class="form-check-input m-0 auto-save-module" type="checkbox"
                                                       id="module_banner_content_{{ $modKey }}" name="module_banner_content_{{ $modKey }}" value="1"
                                                       @checked(($settings['module_banner_content_' . $modKey] ?? '0') === '1')>
                                                <span>Banner Content</span>
                                            </label>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-brand px-4" id="btnSaveWebsiteModules">
                <i class="fa-solid fa-check me-1"></i> Save Website Module Settings
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('websiteModulesForm');
    if (!form) return;

    // Toggle 3-option URL rules panel when Include Category in URLs is toggled
    document.querySelectorAll('.url-cat-toggle').forEach(toggle => {
        toggle.addEventListener('change', function () {
            const target = document.getElementById(this.dataset.target);
            if (!target) return;
            target.classList.toggle('d-none', !this.checked);
            if (this.checked) {
                const postOnlyRadio = target.querySelector('input[type="radio"][value="post_only"]');
                const catSubRadio = target.querySelector('input[type="radio"][value="cat_subcat_post"]');
                if (postOnlyRadio && postOnlyRadio.checked && catSubRadio) {
                    catSubRadio.checked = true;
                }
            }
        });
    });

    // Live-update 3 URL previews as user types custom base slug
    document.querySelectorAll('.url-base-input').forEach(input => {
        input.addEventListener('input', function () {
            const box = this.closest('[data-url-box]');
            if (!box) return;
            const slug = (this.value.trim().toLowerCase().replace(/[^a-z0-9-]+/g, '-').replace(/^-+|-+$/g, '')) || this.placeholder;
            const leaf = 'post';
            const p1 = box.querySelector('.url-preview-1');
            const p2 = box.querySelector('.url-preview-2');
            const p3 = box.querySelector('.url-preview-3');
            if (p1) p1.textContent = `/${slug}/cat/sub/${leaf}`;
            if (p2) p2.textContent = `/${slug}/cat/${leaf}`;
            if (p3) p3.textContent = `/${slug}/${leaf}`;
        });
    });

    let saveTimer = null;
    async function saveViaAjax() {
        const formData = new FormData(form);
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: formData,
            });
            const data = await res.json();
            if (res.ok && data.success) {
                if (typeof window.showAdminToast === 'function') {
                    window.showAdminToast(data.message || 'Website module settings saved.', 'success');
                }
            } else if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('Unable to save website module settings.', 'danger');
            }
        } catch {
            if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('Network error while saving settings.', 'danger');
            }
        }
    }

    function scheduleAjaxSave() {
        clearTimeout(saveTimer);
        saveTimer = setTimeout(saveViaAjax, 180);
    }

    // Only save when clicking "Save Website Module Settings"
});
</script>
@endpush
@endsection

