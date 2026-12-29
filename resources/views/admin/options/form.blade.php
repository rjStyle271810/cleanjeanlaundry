@extends('layouts.admin')

@php $isEdit = $optionsPage->exists; @endphp
@section('title', $isEdit ? 'Edit Options Page: ' . $optionsPage->title : 'Add New Options Page')
@section('page-title', $isEdit ? 'Edit Options Page: ' . $optionsPage->title : 'Add New Options Page')

@section('content')
@include('admin.acf.partials.subnav')

<form method="POST" action="{{ $isEdit ? route('admin.options.pages.update', $optionsPage) : route('admin.options.pages.store') }}">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    <div class="apex-card mb-4">
        <div class="apex-card-header d-flex justify-content-between align-items-center">
            <h6 class="fw-bold m-0"><i class="fa-solid fa-sliders me-2 text-primary"></i>Options Page Attributes</h6>
            <a href="{{ route('admin.options.index') }}" class="btn btn-sm btn-outline-secondary">Back to Options Pages</a>
        </div>

        <div class="apex-card-body p-4 d-grid gap-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="opt_title" class="form-label fw-semibold">Page Title <span class="text-danger">*</span></label>
                    <input type="text" id="opt_title" name="title" class="form-control"
                           value="{{ old('title', $optionsPage->title) }}" placeholder="e.g. Theme Settings" required>
                    <div class="form-text">Displayed as the heading of the Options Page.</div>
                </div>
                <div class="col-md-6">
                    <label for="opt_menu_title" class="form-label fw-semibold">Menu Label</label>
                    <input type="text" id="opt_menu_title" name="menu_title" class="form-control"
                           value="{{ old('menu_title', $optionsPage->menu_title) }}" placeholder="Shown under General Settings in sidebar">
                    <div class="form-text">Optional. Defaults to Page Title if left blank.</div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="opt_slug" class="form-label fw-semibold">Slug</label>
                    <input type="text" id="opt_slug" name="slug" class="form-control font-monospace"
                           value="{{ old('slug', $optionsPage->slug) }}"
                           placeholder="e.g. theme_settings"
                           @if($isEdit) readonly @endif>
                    <div class="form-text">{{ $isEdit ? 'Slug cannot be changed after creation.' : 'Optional. Auto-generated from Page Title if left blank.' }}</div>
                </div>
                <div class="col-md-3">
                    <label for="opt_sort_order" class="form-label fw-semibold">Position</label>
                    <input type="number" id="opt_sort_order" name="sort_order" class="form-control"
                           value="{{ old('sort_order', $optionsPage->sort_order ?? 2) }}" min="0" max="999">
                    <div class="form-text">Menu order (default: 2).</div>
                </div>
                <div class="col-md-3 d-flex align-items-center pt-md-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="opt_active"
                               @checked(old('is_active', $isEdit ? $optionsPage->is_active : true))>
                        <label class="form-check-label fw-semibold" for="opt_active">Active</label>
                    </div>
                </div>
            </div>

            <div>
                <label for="opt_description" class="form-label fw-semibold">Description</label>
                <textarea id="opt_description" name="description" class="form-control" rows="3"
                          placeholder="Brief description of what settings this options page manages...">{{ old('description', $optionsPage->description) }}</textarea>
            </div>

            <div class="pt-3 border-top d-flex justify-content-end gap-2">
                <a href="{{ route('admin.options.index') }}" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-brand px-4">
                    {{ $isEdit ? 'Update Options Page' : 'Create Options Page' }}
                </button>
            </div>
        </div>
    </div>
</form>
@endsection
