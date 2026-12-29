@extends('layouts.admin')

@section('title', 'Edit Service Category: ' . $category->name)
@section('page-title', 'Edit Service Category')

@section('content')
<form method="POST" action="{{ route('admin.services.categories.update', $category) }}">
    @csrf
    @method('PUT')
<div class="row g-4">
    <div class="col-12">
        <div class="apex-card">
            <div class="apex-card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0 fw-bold">Edit Category: {{ $category->name }}</h2>
                <a href="{{ route('admin.services.categories') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Categories
                </a>
            </div>
            <div class="apex-card-body p-4">

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-name">Name</label>
                        <input type="text" id="cat-name" name="name" class="form-control" value="{{ old('name', $category->name) }}" required maxlength="191">
                        <small class="text-muted d-block mt-1">The name is how it appears on your site.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-slug">Slug</label>
                        <input type="text" id="cat-slug" name="slug" class="form-control" value="{{ old('slug', $category->slug) }}" required maxlength="191">
                        <small class="text-muted d-block mt-1">The URL-friendly version of the name.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-parent">Parent Category</label>
                        <select id="cat-parent" name="parent_id" class="form-select">
                            <option value="">None (Top-Level Category)</option>
                            @foreach($parentCategories as $pCat)
                                <option value="{{ $pCat->id }}" @selected(old('parent_id', $category->parent_id) == $pCat->id)>{{ $pCat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-description">Description</label>
                        <textarea id="cat-description" name="description" class="form-control" rows="3">{{ old('description', $category->description) }}</textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block mb-2">Media Cards (50/50 Banner &amp; Thumbnail)</label>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="card h-100 border shadow-none bg-light p-3 text-center">
                                    <div class="fw-semibold small mb-2 text-secondary">Banner Image (50%)</div>
                                    @php $banVal = old('banner_image', $category->banner_image); @endphp
                                    <div class="media-preview-box mb-2 border rounded bg-white d-flex align-items-center justify-content-center overflow-hidden" style="height: 120px;">
                                        <img id="banner-preview" src="{{ $banVal ? (Str::startsWith($banVal, ['http://', 'https://']) ? $banVal : asset($banVal)) : '' }}" alt="Banner preview" class="{{ $banVal ? '' : 'd-none' }} w-100 h-100 object-fit-cover">
                                        <div id="banner-placeholder" class="{{ $banVal ? 'd-none' : '' }} text-muted small p-2">
                                            <i class="fa-regular fa-image fa-lg mb-1 d-block"></i>
                                            <span>No banner set</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="banner_image" id="banner_image" value="{{ $banVal }}">
                                    <div class="d-flex gap-2 justify-content-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openServiceEditMedia('banner_image', 'banner-preview', 'banner-placeholder', 'banner-remove-btn')">Choose</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger {{ $banVal ? '' : 'd-none' }}" id="banner-remove-btn" onclick="clearServiceEditMedia('banner_image', 'banner-preview', 'banner-placeholder', 'banner-remove-btn')">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="card h-100 border shadow-none bg-light p-3 text-center">
                                    <div class="fw-semibold small mb-2 text-secondary">Thumbnail Image (50%)</div>
                                    @php $thumbVal = old('thumbnail_image', $category->thumbnail_image); @endphp
                                    <div class="media-preview-box mb-2 border rounded bg-white d-flex align-items-center justify-content-center overflow-hidden" style="height: 120px;">
                                        <img id="thumbnail-preview" src="{{ $thumbVal ? (Str::startsWith($thumbVal, ['http://', 'https://']) ? $thumbVal : asset($thumbVal)) : '' }}" alt="Thumbnail preview" class="{{ $thumbVal ? '' : 'd-none' }} w-100 h-100 object-fit-cover">
                                        <div id="thumbnail-placeholder" class="{{ $thumbVal ? 'd-none' : '' }} text-muted small p-2">
                                            <i class="fa-regular fa-image fa-lg mb-1 d-block"></i>
                                            <span>No thumbnail set</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="thumbnail_image" id="thumbnail_image" value="{{ $thumbVal }}">
                                    <div class="d-flex gap-2 justify-content-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="openServiceEditMedia('thumbnail_image', 'thumbnail-preview', 'thumbnail-placeholder', 'thumbnail-remove-btn')">Choose</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger {{ $thumbVal ? '' : 'd-none' }}" id="thumbnail-remove-btn" onclick="clearServiceEditMedia('thumbnail_image', 'thumbnail-preview', 'thumbnail-placeholder', 'thumbnail-remove-btn')">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="apex-card">
            <div class="apex-card-header">
                <h2 class="h6 mb-0 fw-bold">SEO &amp; Social</h2>
            </div>
            <div class="apex-card-body p-4">
                @include('admin.partials.seo-editor', ['record' => $category, 'isService' => false, 'slugInMainEditor' => true])
                <div class="d-flex gap-2 mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-brand px-4">Update Category</button>
                    <a href="{{ route('admin.services.categories') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</div>
</form>

@include('admin.media.modal')

<script>
function openServiceEditMedia(fieldId, previewId, placeholderId, removeBtnId) {
    const input = document.getElementById(fieldId);
    const preview = document.getElementById(previewId);
    const placeholder = document.getElementById(placeholderId);
    const removeBtn = document.getElementById(removeBtnId);
    if (!input) return;

    input.onchange = function () {
        if (input.value) {
            if (preview) {
                preview.classList.remove('d-none');
                preview.hidden = false;
            }
            if (placeholder) placeholder.classList.add('d-none');
            if (removeBtn) removeBtn.classList.remove('d-none');
        }
    };
    if (typeof openMediaPicker === 'function') {
        openMediaPicker(fieldId, previewId);
    }
}

function clearServiceEditMedia(fieldId, previewId, placeholderId, removeBtnId) {
    const input = document.getElementById(fieldId);
    const img = document.getElementById(previewId);
    const placeholder = document.getElementById(placeholderId);
    const btn = document.getElementById(removeBtnId);

    if (input) input.value = '';
    if (img) {
        img.src = '';
        img.classList.add('d-none');
    }
    if (placeholder) placeholder.classList.remove('d-none');
    if (btn) btn.classList.add('d-none');
}
</script>
@endsection
