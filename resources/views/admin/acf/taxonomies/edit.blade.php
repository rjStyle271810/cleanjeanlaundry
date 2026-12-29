@extends('layouts.admin')

@section('title', ($taxonomy->exists ? 'Edit Taxonomy: ' . $taxonomy->plural_label : 'Add New Taxonomy') . ' | ACF')
@section('page-title', $taxonomy->exists ? 'Edit Taxonomy' : 'Add New Taxonomy')
@section('page-title-actions')
    @if($taxonomy->exists)
        <a href="{{ route('admin.acf.taxonomies.create') }}" class="btn btn-sm btn-outline-brand">+ Add New Taxonomy</a>
    @endif
@endsection

@section('content')
@include('admin.acf.partials.subnav')

@php
    $selectedPostTypes = old('post_types', (array) ($taxonomy->post_types ?? []));
@endphp

<form method="POST" action="{{ $taxonomy->exists ? route('admin.acf.taxonomies.update', $taxonomy) : route('admin.acf.taxonomies.store') }}">
    @csrf
    @if($taxonomy->exists) @method('PUT') @endif

    <div class="apex-card">
        <div class="apex-card-header">
            <h6 class="fw-bold m-0"><i class="fa-solid fa-tags me-2"></i>Taxonomy Settings</h6>
        </div>
        <div class="apex-card-body p-4">
            <div class="row g-4">
                <div class="col-lg-6 d-grid gap-3 align-content-start">
                    <div>
                        <label class="form-label fw-semibold" for="plural_label">Plural Label <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="plural_label" name="plural_label"
                               value="{{ old('plural_label', $taxonomy->plural_label) }}" placeholder="Genres" required maxlength="120">
                    </div>

                    <div>
                        <label class="form-label fw-semibold" for="singular_label">Singular Label <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="singular_label" name="singular_label"
                               value="{{ old('singular_label', $taxonomy->singular_label) }}" placeholder="Genre" required maxlength="120">
                    </div>

                    <div>
                        <label class="form-label fw-semibold" for="taxonomy_key">Taxonomy Key <span class="text-danger">*</span></label>
                        <input type="text" class="form-control font-monospace" id="taxonomy_key" name="taxonomy_key"
                               value="{{ old('taxonomy_key', $taxonomy->taxonomy_key) }}" placeholder="genre" required maxlength="32">
                        <small class="text-muted">Lower case letters, underscores and dashes only, Max 32 characters.</small>
                    </div>

                    <div>
                        <label class="form-label fw-semibold" for="base_slug">Base URL Slug</label>
                        <input type="text" class="form-control font-monospace" id="base_slug" name="base_slug"
                               value="{{ old('base_slug', $taxonomy->base_slug) }}" placeholder="genre" maxlength="120">
                    </div>
                </div>

                <div class="col-lg-6 d-grid gap-3 align-content-start">
                    <div>
                        <label class="form-label fw-semibold">Post Types</label>
                        <div class="border rounded p-3 bg-body-tertiary d-flex flex-wrap gap-3">
                            @forelse($postTypes as $pt)
                                <label class="form-check-label d-inline-flex align-items-center gap-2 {{ !$pt->publicly_queryable ? 'text-muted' : '' }}">
                                    <input type="checkbox" class="form-check-input mt-0" name="post_types[]" value="{{ $pt->post_type_key }}"
                                           @checked(in_array($pt->post_type_key, $selectedPostTypes, true))
                                           @disabled(!$pt->publicly_queryable && !in_array($pt->post_type_key, $selectedPostTypes, true))>
                                    <span>{{ $pt->plural_label }} <small class="text-muted">({{ $pt->post_type_key }})</small></span>
                                </label>
                            @empty
                                <span class="small text-muted">No active post types yet.</span>
                            @endforelse
                        </div>
                        <small class="text-muted">Select which Post Types use this taxonomy.</small>
                    </div>

                    <div class="border rounded p-3 bg-body-tertiary d-grid gap-3">
                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="hierarchical" name="hierarchical" value="1"
                                   @checked(old('hierarchical', $taxonomy->exists ? $taxonomy->hierarchical : true))>
                            <label class="form-check-label fw-semibold" for="hierarchical">Hierarchical</label>
                            <div class="small text-muted">Hierarchical taxonomies can have parent/child terms (like categories).</div>
                        </div>

                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="publicly_queryable" name="publicly_queryable" value="1"
                                   @checked(old('publicly_queryable', $taxonomy->exists ? $taxonomy->publicly_queryable : true))>
                            <label class="form-check-label fw-semibold" for="publicly_queryable">Publicly Queryable</label>
                        </div>

                        <div class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                                   @checked(old('is_active', $taxonomy->exists ? $taxonomy->is_active : true))>
                            <label class="form-check-label fw-semibold" for="is_active">Active</label>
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
    const singularEl = document.getElementById('singular_label');
    const keyEl = document.getElementById('taxonomy_key');
    let locked = keyEl && keyEl.value.trim() !== '';
    singularEl?.addEventListener('input', () => {
        if (!locked && keyEl) {
            keyEl.value = singularEl.value.toLowerCase().trim().replace(/[^a-z0-9\s_-]/g, '').replace(/[\s-]+/g, '_').slice(0, 32);
        }
    });
    keyEl?.addEventListener('input', () => { locked = keyEl.value.trim() !== ''; });
});
</script>
@endsection
