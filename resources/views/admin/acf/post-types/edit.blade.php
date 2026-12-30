@extends('layouts.admin')

@section('title', ($postType->exists ? 'Edit Post Type: ' . $postType->plural_label : 'Add New Post Type') . ' | ACF')
@section('page-title', $postType->exists ? 'Edit Post Type' : 'Add New Post Type')
@section('page-title-actions')
    @if($postType->exists)
        <a href="{{ route('admin.acf.post-types.create') }}" class="btn btn-sm btn-outline-brand">+ Add New Post Type</a>
    @endif
@endsection

@section('content')
@include('admin.acf.partials.subnav')

@php
    $selectedTaxonomies = old('taxonomies', (array) ($postType->taxonomies ?? []));
    $selectedSupports = old('supports', (array) ($postType->supports ?? \App\Models\AcfPostType::DEFAULT_SUPPORTS));
    $publiclyQueryable = (bool) old('publicly_queryable', $postType->exists ? $postType->publicly_queryable : true);
    $urlMode = old('url_mode', $postType->url_mode ?? 'post_only');
    $baseSlug = old('base_slug', $urlMode === 'slug_only' ? '' : ($postType->base_slug ?? $postType->post_type_key));
@endphp

<form method="POST" action="{{ $postType->exists ? route('admin.acf.post-types.update', $postType) : route('admin.acf.post-types.store') }}" id="postTypeForm">
    @csrf
    @if($postType->exists) @method('PUT') @endif

    <div class="apex-card mb-4">
        <div class="apex-card-header">
            <h6 class="fw-bold m-0"><i class="fa-solid fa-cubes me-2"></i>Basic Settings</h6>
        </div>
        <div class="apex-card-body p-4">
            <div class="row g-4">
                <div class="col-lg-6 d-grid gap-3 align-content-start">
                    <div>
                        <label class="form-label fw-semibold" for="plural_label">Plural Label <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="plural_label" name="plural_label"
                               value="{{ old('plural_label', $postType->plural_label) }}" placeholder="Movies" required maxlength="120">
                    </div>

                    <div>
                        <label class="form-label fw-semibold" for="singular_label">Singular Label <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="singular_label" name="singular_label"
                               value="{{ old('singular_label', $postType->singular_label) }}" placeholder="Movie" required maxlength="120">
                    </div>

                    <div>
                        <label class="form-label fw-semibold" for="post_type_key">Post Type Key <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace" id="post_type_key" name="post_type_key"
                               value="{{ old('post_type_key', $postType->post_type_key) }}" placeholder="movie" required maxlength="20">
                        <small class="text-muted">Lower case letters, underscores and dashes only, Max 20 characters.</small>
                    </div>
                </div>

                <div class="col-lg-6 d-grid gap-3 align-content-start">
                    <div>
                        <label class="form-label fw-semibold">Taxonomies</label>
                        <div id="taxonomiesPickerBox" class="border rounded p-3 bg-body-tertiary">
                            <div class="d-flex flex-wrap gap-3" id="taxonomiesCheckboxes">
                                @forelse($taxonomies as $tax)
                                    @php $isChecked = in_array($tax->taxonomy_key, $selectedTaxonomies, true); @endphp
                                    <label class="form-check-label d-inline-flex align-items-center gap-2 {{ (!$publiclyQueryable && !$isChecked) ? 'text-muted opacity-50' : '' }}"
                                           data-tax-item data-preselected="{{ $isChecked ? '1' : '0' }}">
                                        <input type="checkbox"
                                               class="form-check-input mt-0"
                                               name="taxonomies[]"
                                               value="{{ $tax->taxonomy_key }}"
                                               @checked($isChecked)
                                               @disabled(!$publiclyQueryable && !$isChecked)>
                                        <span>{{ $tax->plural_label }} <small class="text-muted">({{ $tax->taxonomy_key }})</small></span>
                                    </label>
                                @empty
                                    <span class="small text-muted">No taxonomies created yet. <a href="{{ route('admin.acf.taxonomies.create') }}">Create a Taxonomy</a> first.</span>
                                @endforelse
                            </div>
                            <div id="taxonomiesLockedHint" class="small text-warning mt-2 {{ $publiclyQueryable ? 'd-none' : '' }}">
                                <i class="fa-solid fa-lock me-1"></i>
                                <strong>Publicly Queryable</strong> is turned off — new taxonomies cannot be chosen. Existing selected taxonomies remain preserved unless unchecked.
                            </div>
                        </div>
                        <small class="text-muted">Select existing taxonomies to classify items of the post type.</small>
                    </div>

                    <div class="border rounded p-3 bg-body-tertiary d-grid gap-3">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_public" name="is_public" value="1"
                                   @checked(old('is_public', $postType->exists ? $postType->is_public : true)) @disabled($postType->is_builtin && $postType->post_type_key === 'faqs')>
                            <label class="form-check-label fw-semibold" for="is_public">Public</label>
                            <div class="small text-muted">
    {{ $postType->is_builtin && $postType->post_type_key === 'faqs'
        ? 'FAQ entries are managed here and displayed in the FAQ sections.'
        : 'Allow this post type to be publicly visible.' }}
</div>
                        </div>

                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="hierarchical" name="hierarchical" value="1"
                                   @checked(old('hierarchical', $postType->hierarchical))>
                            <label class="form-check-label fw-semibold" for="hierarchical">Hierarchical</label>
                            <div class="small text-muted">Hierarchical post types can have descendants (like pages).</div>
                        </div>

                        <div class="form-check form-switch m-0 pt-2 border-top">
                            <input class="form-check-input" type="checkbox" role="switch" id="advancedConfigToggle" checked>
                            <label class="form-check-label fw-semibold" for="advancedConfigToggle">Advanced Configuration</label>
                            <div class="small text-muted">Show General &amp; URLs configuration below.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Advanced Settings Card: ONLY 2 Tabs (General & URLs) --}}
    <div class="apex-card" id="advancedSettingsCard">
        <div class="apex-card-header d-flex align-items-center justify-content-between">
            <h6 class="fw-bold m-0"><i class="fa-solid fa-sliders me-2"></i>Advanced Settings</h6>
        </div>
        <div class="apex-card-header p-2 border-top-0">
            <ul class="nav nav-tabs border-bottom-0" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pt-tab-general" data-bs-toggle="tab" data-bs-target="#pt-pane-general" type="button" role="tab">General</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pt-tab-urls" data-bs-toggle="tab" data-bs-target="#pt-pane-urls" type="button" role="tab">URLs</button>
                </li>
            </ul>
        </div>
        <div class="apex-card-body p-4 tab-content">
            {{-- Tab 1: General --}}
            <div class="tab-pane fade show active" id="pt-pane-general" role="tabpanel">
                <div class="mb-4">
                    <label class="form-label fw-semibold d-block">Supports</label>
                    <small class="text-muted d-block mb-3">Enable various features in the content editor.</small>
                    <div class="row g-2" style="max-width: 720px;">
                        @foreach(\App\Models\AcfPostType::AVAILABLE_SUPPORTS as $supKey => $supLabel)
                            <div class="col-6 col-md-3">
                                <label class="form-check-label d-flex align-items-center gap-2">
                                    <input type="checkbox" class="form-check-input mt-0" name="supports[]" value="{{ $supKey }}"
                                           @checked(in_array($supKey, $selectedSupports, true))>
                                    <span>{{ $supLabel }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <hr class="my-3">

                <div class="row g-3 mb-4" style="max-width: 720px;">
                    <div class="col-md-8">
                        <label class="form-label fw-semibold" for="menu_icon">Menu Icon</label>
                        @php $currentIcon = old('menu_icon', $postType->menu_icon ?: 'fa-solid fa-thumbtack'); @endphp
                        <div class="input-group">
                            <span class="input-group-text" id="menuIconPreviewBox"><i class="{{ $currentIcon }}" id="menuIconPreview"></i></span>
                            <input type="text" class="form-control font-monospace" id="menu_icon" name="menu_icon"
                                   value="{{ old('menu_icon', $postType->menu_icon) }}" placeholder="fa-solid fa-thumbtack" maxlength="120"
                                   oninput="document.getElementById('menuIconPreview').className = this.value.trim() || 'fa-solid fa-thumbtack';">
                        </div>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            @foreach(['fa-solid fa-thumbtack', 'fa-solid fa-newspaper', 'fa-solid fa-briefcase', 'fa-solid fa-images', 'fa-solid fa-circle-question', 'fa-solid fa-quote-left', 'fa-solid fa-box-open', 'fa-solid fa-film', 'fa-solid fa-calendar-days', 'fa-solid fa-folder-open', 'fa-solid fa-star', 'fa-solid fa-users'] as $presetIcon)
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2" title="{{ $presetIcon }}"
                                        onclick="document.getElementById('menu_icon').value='{{ $presetIcon }}'; document.getElementById('menuIconPreview').className='{{ $presetIcon }}';">
                                    <i class="{{ $presetIcon }}"></i>
                                </button>
                            @endforeach
                        </div>
                        <small class="text-muted">FontAwesome class for sidebar &amp; module cards.</small>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="sort_order">Menu Order</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order"
                               value="{{ old('sort_order', $postType->exists ? $postType->sort_order : '') }}" min="0" max="9999" placeholder="Auto">
                        <small class="text-muted">Optional. Leave blank to append in order.</small>
                    </div>
                </div>

                <div class="mb-4" style="max-width: 720px;">
                    <label class="form-label fw-semibold" for="description">Description</label>
                    <input type="text" class="form-control" id="description" name="description"
                           value="{{ old('description', $postType->description) }}" maxlength="1000">
                    <small class="text-muted">A descriptive summary of the post type.</small>
                </div>

                <hr class="my-3">

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                           @checked(old('is_active', $postType->exists ? $postType->is_active : true))>
                    <label class="form-check-label fw-semibold" for="is_active">Active</label>
                    <div class="small text-muted">Active post types are enabled and registered in the CMS.</div>
                </div>
            </div>

            {{-- Tab 2: URLs --}}
            <div class="tab-pane fade" id="pt-pane-urls" role="tabpanel">
                <div class="row g-4">
                    <div class="col-lg-6 d-grid gap-3 align-content-start">
                        <div>
                            <label class="form-label fw-semibold" for="base_slug">Base Slug</label>
                            <div class="input-group">
                                <span class="input-group-text">/</span>
                                <input type="text" class="form-control font-monospace" id="base_slug" name="base_slug"
                                       value="{{ $baseSlug }}" placeholder="{{ $urlMode === 'slug_only' ? '' : 'blog' }}" maxlength="120">
                            </div>
                            <small class="text-muted">Rewrite the URL using this base slug.</small>
                        </div>

                        <div class="border rounded p-3 bg-body-tertiary">
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" role="switch" id="publicly_queryable" name="publicly_queryable" value="1"
                                       @checked($publiclyQueryable) @disabled($postType->is_builtin && $postType->post_type_key === 'faqs')>
                                <label class="form-check-label fw-semibold" for="publicly_queryable">Publicly Queryable</label>
                                <div class="small text-muted">
                                    When disabled, items of this post type have no public frontend URL (returns 404) and new categories/taxonomies cannot be added.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <label class="form-label fw-semibold d-block mb-2">URL Structure</label>
                        <div class="border rounded p-3 bg-body-tertiary d-grid gap-2">
                            <label class="form-check-label d-flex align-items-center gap-2">
                                <input type="radio" class="form-check-input mt-0" name="url_mode" value="cat_subcat_post"
                                       @checked($urlMode === 'cat_subcat_post')>
                                <span><strong>Cat / Subcat / Post</strong> <code class="ms-1 text-danger" data-url-preview="cat_subcat_post">/{{ $baseSlug ?: 'post' }}/cat/sub/post</code></span>
                            </label>
                            <label class="form-check-label d-flex align-items-center gap-2">
                                <input type="radio" class="form-check-input mt-0" name="url_mode" value="cat_post"
                                       @checked($urlMode === 'cat_post')>
                                <span><strong>Category / Post</strong> <code class="ms-1 text-danger" data-url-preview="cat_post">/{{ $baseSlug ?: 'post' }}/cat/post</code></span>
                            </label>
                            <label class="form-check-label d-flex align-items-center gap-2">
                                <input type="radio" class="form-check-input mt-0" name="url_mode" value="post_only"
                                       @checked($urlMode === 'post_only')>
                                <span><strong>Post Only</strong> <code class="ms-1 text-danger" data-url-preview="post_only">/{{ $baseSlug ?: 'post' }}/post</code></span>
                            </label>
                            <label class="form-check-label d-flex align-items-center gap-2">
                                <input type="radio" class="form-check-input mt-0" name="url_mode" value="slug_only"
                                       @checked($urlMode === 'slug_only')>
                                <span><strong>Post Name (Root)</strong> <code class="ms-1 text-danger" data-url-preview="slug_only">/post-name</code></span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end mt-4">
        <button type="submit" class="btn btn-brand px-4 fw-semibold">
            <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
        </button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const advToggle = document.getElementById('advancedConfigToggle');
    const advCard = document.getElementById('advancedSettingsCard');
    advToggle?.addEventListener('change', () => {
        if (advCard) advCard.hidden = !advToggle.checked;
    });

    const singularEl = document.getElementById('singular_label');
    const keyEl = document.getElementById('post_type_key');
    const baseSlugEl = document.getElementById('base_slug');
    let keyLocked = keyEl && keyEl.value.trim() !== '';

    const toKey = (str) => String(str || '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9\s_-]/g, '')
        .replace(/[\s-]+/g, '_')
        .slice(0, 20);

    singularEl?.addEventListener('input', () => {
        if (!keyLocked && keyEl) {
            keyEl.value = toKey(singularEl.value);
            if (baseSlugEl && baseSlugEl.value.trim() === '') {
                updateUrlPreviews(keyEl.value);
            }
        }
    });
    keyEl?.addEventListener('input', () => {
        keyLocked = keyEl.value.trim() !== '';
    });

    const updateUrlPreviews = (slug) => {
        const clean = (slug || 'post').replace(/^\/+|\/+$/g, '') || 'post';
        const p1 = document.querySelector('[data-url-preview="cat_subcat_post"]');
        const p2 = document.querySelector('[data-url-preview="cat_post"]');
        const p3 = document.querySelector('[data-url-preview="post_only"]');
        if (p1) p1.textContent = `/${clean}/cat/sub/post`;
        if (p2) p2.textContent = `/${clean}/cat/post`;
        if (p3) p3.textContent = `/${clean}/post`;
    };

    baseSlugEl?.addEventListener('input', () => updateUrlPreviews(baseSlugEl.value));

    const urlModeRadios = document.querySelectorAll('input[name="url_mode"]');
    let lastNonRootBaseSlug = baseSlugEl && baseSlugEl.value.trim() !== ''
        ? baseSlugEl.value.trim()
        : (keyEl?.value?.trim() || '');

    const syncUrlModeBaseSlug = () => {
        const selected = document.querySelector('input[name="url_mode"]:checked')?.value;
        if (!baseSlugEl) return;

        if (selected === 'slug_only') {
            if (baseSlugEl.value.trim() !== '') {
                lastNonRootBaseSlug = baseSlugEl.value.trim();
            }
            baseSlugEl.value = '';
            baseSlugEl.placeholder = '';
            updateUrlPreviews(keyEl?.value || 'post');
        } else {
            baseSlugEl.placeholder = 'blog';
            if (baseSlugEl.value.trim() === '') {
                baseSlugEl.value = lastNonRootBaseSlug || keyEl?.value?.trim() || '';
            }
            updateUrlPreviews(baseSlugEl.value);
        }
    };

    urlModeRadios.forEach(radio => {
        radio.addEventListener('change', syncUrlModeBaseSlug);
    });
    syncUrlModeBaseSlug();

    const pqSwitch = document.getElementById('publicly_queryable');
    const taxHint = document.getElementById('taxonomiesLockedHint');
    const syncTaxLock = () => {
        const allow = Boolean(pqSwitch?.checked);
        if (taxHint) taxHint.classList.toggle('d-none', allow);
        document.querySelectorAll('[data-tax-item]').forEach(lbl => {
            const cb = lbl.querySelector('input[type="checkbox"]');
            if (!cb) return;
            const isChecked = cb.checked;
            if (!allow && !isChecked) {
                cb.disabled = true;
                lbl.classList.add('text-muted', 'opacity-50');
            } else {
                cb.disabled = false;
                lbl.classList.remove('text-muted', 'opacity-50');
            }
        });
    };
    pqSwitch?.addEventListener('change', syncTaxLock);
    syncTaxLock();
});
</script>
@endsection

