@extends('layouts.admin')

@section('title', 'Service Categories')
@section('page-title', 'Service Categories')

@section('content')
<div class="row g-4 taxonomy-sticky-layout">
    <!-- Left Column: Add Category Form (with 50-50 Banner/Thumbnail and 5 Suggestions) -->
    <div class="col-lg-5" data-sticky-sidebar>
        <div class="apex-card mb-4">
            <div class="apex-card-header">
                <h2 class="h6 mb-0 fw-bold">Add New Category</h2>
            </div>
            <div class="apex-card-body p-3">
                <form method="POST" action="{{ route('admin.services.categories.store') }}" id="add-service-category-form">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-name">Name</label>
                        <input type="text" id="cat-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="191" placeholder="e.g. Accommodation Support">
                        <small class="text-muted d-block mt-1">The name is how it appears on your services and category archives.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-slug">Slug</label>
                        <input type="text" id="cat-slug" name="slug" class="form-control" value="{{ old('slug') }}" maxlength="191" placeholder="e.g. accommodation-support">
                        <small class="text-muted d-block mt-1">URL-friendly slug (letters, numbers, hyphens).</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-parent">Parent Category</label>
                        <select id="cat-parent" name="parent_id" class="form-select">
                            <option value="">None (Top-Level Category)</option>
                            @foreach($parentCategories as $pCat)
                                <option value="{{ $pCat->id }}" @selected(old('parent_id') == $pCat->id)>{{ $pCat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-description">Description</label>
                        <textarea id="cat-description" name="description" class="form-control" rows="3" placeholder="Category overview and purpose...">{{ old('description') }}</textarea>
                    </div>

                    <!-- 2 Card Area 50-50: Banner and Thumbnail -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block mb-2">Media Cards (50/50 Banner &amp; Thumbnail)</label>
                        <div class="row g-2">
                            <div class="col-md-6 col-12">
                                <div class="card h-100 border shadow-none bg-light p-2 text-center position-relative">
                                    <div class="fw-semibold small mb-2 text-secondary">Banner Image (50%)</div>
                                    <div class="media-preview-box mb-2 border rounded bg-white d-flex align-items-center justify-content-center overflow-hidden" style="height: 100px;">
                                        <img id="banner-preview" src="{{ old('banner_image') ? asset(old('banner_image')) : '' }}" alt="Banner preview" class="{{ old('banner_image') ? '' : 'd-none' }} w-100 h-100 object-fit-cover">
                                        <div id="banner-placeholder" class="{{ old('banner_image') ? 'd-none' : '' }} text-muted small p-2">
                                            <i class="fa-regular fa-image fa-lg mb-1 d-block"></i>
                                            <span class="d-block" style="font-size: 0.72rem;">No banner set</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="banner_image" id="banner_image" value="{{ old('banner_image') }}">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;" onclick="openServiceMediaForField('banner_image', 'banner-preview', 'banner-placeholder', 'banner-remove-btn')">Choose</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 {{ old('banner_image') ? '' : 'd-none' }}" id="banner-remove-btn" style="font-size: 0.75rem;" onclick="clearServiceMediaField('banner_image', 'banner-preview', 'banner-placeholder', 'banner-remove-btn')">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6 col-12">
                                <div class="card h-100 border shadow-none bg-light p-2 text-center position-relative">
                                    <div class="fw-semibold small mb-2 text-secondary">Thumbnail Image (50%)</div>
                                    <div class="media-preview-box mb-2 border rounded bg-white d-flex align-items-center justify-content-center overflow-hidden" style="height: 100px;">
                                        <img id="thumbnail-preview" src="{{ old('thumbnail_image') ? asset(old('thumbnail_image')) : '' }}" alt="Thumbnail preview" class="{{ old('thumbnail_image') ? '' : 'd-none' }} w-100 h-100 object-fit-cover">
                                        <div id="thumbnail-placeholder" class="{{ old('thumbnail_image') ? 'd-none' : '' }} text-muted small p-2">
                                            <i class="fa-regular fa-image fa-lg mb-1 d-block"></i>
                                            <span class="d-block" style="font-size: 0.72rem;">No thumbnail set</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="thumbnail_image" id="thumbnail_image" value="{{ old('thumbnail_image') }}">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;" onclick="openServiceMediaForField('thumbnail_image', 'thumbnail-preview', 'thumbnail-placeholder', 'thumbnail-remove-btn')">Choose</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 {{ old('thumbnail_image') ? '' : 'd-none' }}" id="thumbnail-remove-btn" style="font-size: 0.75rem;" onclick="clearServiceMediaField('thumbnail_image', 'thumbnail-preview', 'thumbnail-placeholder', 'thumbnail-remove-btn')">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2">Add Category</button>
                </form>
            </div>
        </div>

        <!-- 5 Suggested Categories Card -->
        <div class="apex-card">
            <div class="apex-card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0 fw-bold">5 Suggested Categories</h2>
                <span class="badge bg-brand-subtle text-brand border">Quick Add</span>
            </div>
            <div class="apex-card-body p-3">
                <p class="text-muted small mb-2">Click any of these 5 tailored suggestions to pre-fill or create instantly:</p>
                <div class="list-group list-group-flush border rounded overflow-hidden">
                    @foreach($suggestions as $sug)
                        @php
                            $alreadyExists = $allCategories->contains('slug', $sug['slug']);
                        @endphp
                        <div class="list-group-item p-2 d-flex justify-content-between align-items-center {{ $alreadyExists ? 'bg-light' : '' }}">
                            <div class="me-2 overflow-hidden">
                                <div class="fw-semibold small d-flex align-items-center gap-1">
                                    <span>{{ $sug['name'] }}</span>
                                    @if($alreadyExists)
                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size:0.65rem;">Created</span>
                                    @endif
                                </div>
                                <div class="text-muted" style="font-size: 0.73rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 260px;">
                                    {{ $sug['description'] }}
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.72rem;"
                                        onclick="applyServiceSuggestion(@js($sug['name']), @js($sug['slug']), @js($sug['description']))">
                                    Fill
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Categories Table -->
    <div class="col-lg-7">
        <div class="apex-card">
            <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="{{ route('admin.services.categories', ['status' => 'all', 'search' => $search ?? '']) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? $categories->count() }}</span>
                    </a>
                    <a href="{{ route('admin.services.categories', ['status' => 'trash', 'search' => $search ?? '']) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'trash' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        Trash <span class="badge bg-white text-dark ms-1">{{ $counts['trash'] ?? 0 }}</span>
                    </a>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('admin.services.categories') }}" class="d-flex gap-2">
                        <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
                        <input type="search" name="search" class="form-control form-control-sm" placeholder="Search categories..." value="{{ $search ?? '' }}" style="width: 210px;">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                        @if(!empty($search))
                            <a href="{{ route('admin.services.categories', ['status' => $status ?? 'all']) }}" class="btn btn-sm btn-link text-decoration-none">Reset</a>
                        @endif
                    </form>
                    @include('admin.partials.screen-options', ['screenId' => 'service_categories', 'mode' => 'button'])
                </div>
            </div>
            @include('admin.partials.screen-options', [
                'screenId' => 'service_categories',
                'mode' => 'panel',
                'columns' => ['thumb' => 'Thumb', 'description' => 'Description', 'slug' => 'Slug', 'count' => 'Count'],
            ])

            <div class="apex-card-body p-0">
                <div class="table-responsive">
                    @php $canReorderSrvCats = ($status ?? 'all') !== 'trash' && \App\Support\ModuleOrdering::isReorderEnabledForTarget('service_categories'); @endphp
                    <table class="table apex-table align-middle mb-0" data-screen-table="service_categories">
                        <thead>
                            <tr>
                                @if($canReorderSrvCats)<th style="width: 32px;" class="ps-2" aria-label="Reorder"></th>@endif
                                <th data-screen-col="thumb" scope="col" style="width: 50px;">Thumb</th>
                                <th scope="col" style="min-width: 200px;">Name</th>
                                <th data-screen-col="description" scope="col" style="min-width: 260px; width: 38%;">Description</th>
                                <th data-screen-col="slug" scope="col" class="text-nowrap">Slug</th>
                                <th data-screen-col="count" scope="col" class="text-end pe-3">Count</th>
                            </tr>
                        </thead>
                        <tbody @if($canReorderSrvCats) data-reorder-url="{{ route('admin.content.reorder', 'service_categories') }}" @endif>
                            @forelse($categories as $cat)
                                @php $srvCount = $cat->services_count ?? 0; @endphp
                                <tr data-row-id="{{ $cat->id }}">
                                    @if($canReorderSrvCats)
                                        <td class="ps-2 text-muted text-center" style="width: 32px;">
                                            <span class="cms-row-drag-handle" draggable="true" title="Drag to reorder" style="cursor: grab; user-select: none;">&#8942;&#8942;</span>
                                        </td>
                                    @endif
                                    <td data-screen-col="thumb">
                                        <div class="rounded overflow-hidden bg-light border d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            @if($cat->thumbnail_image)
                                                <img src="{{ Str::startsWith($cat->thumbnail_image, ['http://', 'https://']) ? $cat->thumbnail_image : asset($cat->thumbnail_image) }}" alt="{{ $cat->name }}" class="w-100 h-100 object-fit-cover">
                                            @elseif($cat->banner_image)
                                                <img src="{{ Str::startsWith($cat->banner_image, ['http://', 'https://']) ? $cat->banner_image : asset($cat->banner_image) }}" alt="{{ $cat->name }}" class="w-100 h-100 object-fit-cover">
                                            @else
                                                <span class="text-muted" style="font-size: 0.65rem;">None</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @php $isDefault = ($defaultCategoryId ?? null) === $cat->id; @endphp
                                        <a href="{{ route('admin.services.categories.edit', $cat) }}" class="fw-semibold text-decoration-none">
                                            {{ $cat->name }}
                                        </a>
                                        @if($isDefault)
                                            <span class="badge bg-brand-subtle text-brand border ms-1" style="font-size: 0.68rem;">Default</span>
                                        @endif
                                        @if($cat->parent)
                                            <div class="text-muted small">&uarr; {{ $cat->parent->name }}</div>
                                        @endif
                                        <div class="cms-row-actions d-flex flex-wrap align-items-center gap-2 mt-1 small">
                                            @if(($status ?? 'all') === 'trash')
                                                <form method="POST" action="{{ route('admin.services.categories.restore', $cat->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-link text-success p-0 small">Restore</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.services.categories.force-delete', $cat->id) }}" class="d-inline"
                                                      onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently?', 'This cannot be undone.', () => this.submit());">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-link text-danger p-0 small">Delete Permanently</button>
                                                </form>
                                            @else
                                                <a href="{{ route('admin.services.categories.edit', $cat) }}" class="cms-action-edit">Edit</a> <a class="cms-action-view" href="{{ route('clean-jean.category', ['services', $cat->slug]) }}" target="_blank" rel="noopener">View</a>
                                                @if(auth()->user()?->canDuplicateModule('services.categories'))
                                                    <form method="POST" action="{{ route('admin.services.categories.duplicate', $cat) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link p-0 small cms-action-duplicate">Duplicate</button>
                                                    </form>
                                                @endif
                                                @unless($isDefault)
                                                    <form method="POST" action="{{ route('admin.services.categories.make-default', $cat->id) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link text-secondary p-0 small">Make Default</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.services.categories.destroy', $cat) }}" class="d-inline"
                                                          onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash?', 'Move this service category to Trash?', () => this.submit());">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-link text-danger p-0 small cms-action-delete">Trash</button>
                                                    </form>
                                                @endunless
                                            @endif
                                        </div>
                                    </td>
                                    <td data-screen-col="description" class="text-muted small">
                                        {{ $cat->description ? Str::limit($cat->description, 90) : '—' }}
                                    </td>
                                    <td data-screen-col="slug" class="text-nowrap">
                                        <code class="text-muted" style="font-size: 0.82rem;">{{ $cat->slug }}</code>
                                    </td>
                                    <td data-screen-col="count" class="text-end pe-3">
                                        @if($srvCount > 0)
                                            <a href="{{ route('admin.services.index', ['category' => $cat->slug]) }}" class="badge bg-brand-subtle text-brand border text-decoration-none fw-bold px-2 py-1" title="View {{ $srvCount }} {{ Str::plural('service', $srvCount) }}">
                                                {{ $srvCount }}
                                            </a>
                                        @else
                                            <span class="text-muted small">0</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        No categories found. Create your first category on the left.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

@include('admin.media.modal')

<script>
function openServiceMediaForField(fieldId, previewId, placeholderId, removeBtnId) {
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

function clearServiceMediaField(fieldId, previewId, placeholderId, removeBtnId) {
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

function applyServiceSuggestion(name, slug, desc) {
    document.getElementById('cat-name').value = name;
    document.getElementById('cat-slug').value = slug;
    document.getElementById('cat-description').value = desc;
}
</script>
@endsection


