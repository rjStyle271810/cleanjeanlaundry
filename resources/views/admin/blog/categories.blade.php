@extends('layouts.admin')

@section('title', 'Categories')
@section('page-title', 'Blog Categories')

@section('content')
<div class="row g-4 taxonomy-sticky-layout">
    <!-- Left Column: Add Category Form (with 50-50 Banner/Thumbnail and 5 Suggestions) -->
    <div class="col-lg-5" data-sticky-sidebar>
        <div class="apex-card mb-4">
            <div class="apex-card-header">
                <h2 class="h6 mb-0 fw-bold">Add New Category</h2>
            </div>
            <div class="apex-card-body p-3">
                <form method="POST" action="{{ route('admin.blog.categories.store') }}" id="add-category-form">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-name">Name</label>
                        <input type="text" id="cat-name" name="name" class="form-control" value="{{ old('name') }}" required maxlength="191" placeholder="e.g. Community Access">
                        <small class="text-muted d-block mt-1">The name is how it appears on your blog and category archives.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="cat-slug">Slug</label>
                        <input type="text" id="cat-slug" name="slug" class="form-control" value="{{ old('slug') }}" maxlength="191" placeholder="e.g. community-access">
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

                    <!-- 2 Card Area 50-50: Banner and Thumbnail (Requested by User) -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block mb-2">Media Cards (50/50 Banner &amp; Thumbnail)</label>
                        <div class="row g-2">
                            <!-- Banner 50% Card -->
                            <div class="col-md-6 col-12">
                                <div class="card h-100 border shadow-none bg-light p-2 text-center position-relative">
                                    <div class="fw-semibold small mb-2 text-secondary">Banner Image (50%)</div>
                                    <div class="media-preview-box mb-2 border rounded bg-white d-flex align-items-center justify-content-center overflow-hidden" style="height: 100px;">
                                        <img id="banner-preview" src="{{ old('banner_image') ?: '' }}" alt="Banner preview" class="{{ old('banner_image') ? '' : 'd-none' }} w-100 h-100 object-fit-cover">
                                        <div id="banner-placeholder" class="{{ old('banner_image') ? 'd-none' : '' }} text-muted small p-2">
                                            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" class="mb-1"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                            <span class="d-block" style="font-size: 0.72rem;">No banner set</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="banner_image" id="banner_image" value="{{ old('banner_image') }}">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;" onclick="openMediaForField('banner_image', 'banner-preview', 'banner-placeholder')">Choose</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 {{ old('banner_image') ? '' : 'd-none' }}" id="banner-remove-btn" style="font-size: 0.75rem;" onclick="clearMediaField('banner_image', 'banner-preview', 'banner-placeholder', 'banner-remove-btn')">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Thumbnail 50% Card -->
                            <div class="col-md-6 col-12">
                                <div class="card h-100 border shadow-none bg-light p-2 text-center position-relative">
                                    <div class="fw-semibold small mb-2 text-secondary">Thumbnail Image (50%)</div>
                                    <div class="media-preview-box mb-2 border rounded bg-white d-flex align-items-center justify-content-center overflow-hidden" style="height: 100px;">
                                        <img id="thumbnail-preview" src="{{ old('thumbnail_image') ?: '' }}" alt="Thumbnail preview" class="{{ old('thumbnail_image') ? '' : 'd-none' }} w-100 h-100 object-fit-cover">
                                        <div id="thumbnail-placeholder" class="{{ old('thumbnail_image') ? 'd-none' : '' }} text-muted small p-2">
                                            <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" class="mb-1"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                            <span class="d-block" style="font-size: 0.72rem;">No thumbnail set</span>
                                        </div>
                                    </div>
                                    <input type="hidden" name="thumbnail_image" id="thumbnail_image" value="{{ old('thumbnail_image') }}">
                                    <div class="d-flex gap-1 justify-content-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size: 0.75rem;" onclick="openMediaForField('thumbnail_image', 'thumbnail-preview', 'thumbnail-placeholder')">Choose</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 {{ old('thumbnail_image') ? '' : 'd-none' }}" id="thumbnail-remove-btn" style="font-size: 0.75rem;" onclick="clearMediaField('thumbnail_image', 'thumbnail-preview', 'thumbnail-placeholder', 'thumbnail-remove-btn')">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-brand w-100 py-2">Add Category</button>
                </form>
            </div>
        </div>

        <!-- Extra 5 Suggestions Card (Requested by User) -->
        <div class="apex-card">
            <div class="apex-card-header d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0 fw-bold">5 Suggested Categories</h2>
                <span class="badge bg-brand-subtle text-brand border">Quick Add</span>
            </div>
            <div class="apex-card-body p-3">
                <p class="text-muted small mb-2">Click any of these 5 tailored suggestions to pre-fill or create instantly:</p>
                <div class="list-group list-group-flush border rounded overflow-hidden">
                    @foreach($suggestions as $idx => $sug)
                        @php
                            $alreadyExists = $categories->contains('slug', $sug['slug']);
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
                                        onclick="applySuggestion('{{ addslashes($sug['name']) }}', '{{ $sug['slug'] }}', '{{ addslashes($sug['description']) }}', '{{ $sug['banner_image'] }}', '{{ $sug['thumbnail_image'] }}')">
                                    Fill
                                </button>
                                @unless($alreadyExists)
                                    <form method="POST" action="{{ route('admin.blog.categories.store') }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="name" value="{{ $sug['name'] }}">
                                        <input type="hidden" name="slug" value="{{ $sug['slug'] }}">
                                        <input type="hidden" name="description" value="{{ $sug['description'] }}">
                                        <input type="hidden" name="banner_image" value="{{ $sug['banner_image'] }}">
                                        <input type="hidden" name="thumbnail_image" value="{{ $sug['thumbnail_image'] }}">
                                        <button type="submit" class="btn btn-sm btn-brand py-0 px-2" style="font-size: 0.72rem;">+ Create</button>
                                    </form>
                                @endunless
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
                    <a href="{{ route('admin.blog.categories', ['status' => 'all', 's' => $search]) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? $categories->count() }}</span>
                    </a>
                    <a href="{{ route('admin.blog.categories', ['status' => 'trash', 's' => $search]) }}"
                       class="btn btn-sm {{ ($status ?? 'all') === 'trash' ? 'btn-brand' : 'btn-outline-secondary' }}">
                        Trash <span class="badge bg-white text-dark ms-1">{{ $counts['trash'] ?? 0 }}</span>
                    </a>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="GET" action="{{ route('admin.blog.categories') }}" class="d-flex align-items-center gap-2">
                        <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
                        <input type="text" name="s" class="form-control form-control-sm" placeholder="Search categories..." value="{{ $search ?? '' }}">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
                        @if($search)
                            <a href="{{ route('admin.blog.categories', ['status' => $status ?? 'all']) }}" class="btn btn-sm btn-link text-decoration-none">Clear</a>
                        @endif
                    </form>
                    @include('admin.partials.screen-options', ['screenId' => 'blog_categories', 'mode' => 'button'])
                </div>
            </div>
            @include('admin.partials.screen-options', [
                'screenId' => 'blog_categories',
                'mode' => 'panel',
                'columns' => ['thumb' => 'Thumb', 'description' => 'Description', 'slug' => 'Slug', 'count' => 'Count'],
            ])

            <div class="apex-card-body p-0">
                <div class="table-responsive">
                    @php $canReorderCats = ($status ?? 'all') !== 'trash' && \App\Support\ModuleOrdering::isReorderEnabledForTarget('blog_categories'); @endphp
                    <table class="table apex-table align-middle mb-0" data-screen-table="blog_categories">
                        <thead>
                            <tr>
                                @if($canReorderCats)<th style="width: 32px;" class="ps-2" aria-label="Reorder"></th>@endif
                                <th data-screen-col="thumb" scope="col" style="width: 50px;">Thumb</th>
                                <th scope="col" style="min-width: 200px;">Name</th>
                                <th data-screen-col="description" scope="col" style="min-width: 260px; width: 38%;">Description</th>
                                <th data-screen-col="slug" scope="col" class="text-nowrap">Slug</th>
                                <th data-screen-col="count" scope="col" class="text-end pe-3">Count</th>
                            </tr>
                        </thead>
                        <tbody @if($canReorderCats) data-reorder-url="{{ route('admin.content.reorder', 'blog_categories') }}" @endif>
                            @forelse($categories as $cat)
                                @php
                                    $postCount = $cat->posts_count;
                                @endphp
                                <tr data-row-id="{{ $cat->id }}">
                                    @if($canReorderCats)
                                        <td class="ps-2 text-muted text-center" style="width: 32px;">
                                            <span class="cms-row-drag-handle" draggable="true" title="Drag to reorder" style="cursor: grab; user-select: none;">&#8942;&#8942;</span>
                                        </td>
                                    @endif
                                    <td data-screen-col="thumb">
                                        <div class="rounded overflow-hidden bg-light border d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                            @if($cat->thumbnail_image)
                                                <img src="{{ $cat->thumbnail_image }}" alt="{{ $cat->name }}" class="w-100 h-100 object-fit-cover">
                                            @elseif($cat->banner_image)
                                                <img src="{{ $cat->banner_image }}" alt="{{ $cat->name }}" class="w-100 h-100 object-fit-cover">
                                            @else
                                                <span class="text-muted" style="font-size: 0.65rem;">None</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        @php $isDefault = ($defaultCategoryId ?? null) === $cat->id; @endphp
                                        <a href="{{ route('admin.blog.categories.edit', $cat) }}" class="fw-semibold text-decoration-none">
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
                                                <form method="POST" action="{{ route('admin.blog.categories.restore', $cat->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-link text-success p-0 small">Restore</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.blog.categories.force-delete', $cat->id) }}" class="d-inline"
                                                      onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently?', 'This cannot be undone.', () => this.submit());">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-link text-danger p-0 small">Delete Permanently</button>
                                                </form>
                                            @else
                                                <a href="{{ route('admin.blog.categories.edit', $cat) }}" class="cms-action-edit">Edit</a> <a class="cms-action-view" href="{{ route('clean-jean.category', ['blog', $cat->slug]) }}" target="_blank" rel="noopener">View</a>
                                                @if(auth()->user()?->canDuplicateModule('blog.categories'))
                                                    <form method="POST" action="{{ route('admin.blog.categories.duplicate', $cat) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link p-0 small cms-action-duplicate">Duplicate</button>
                                                    </form>
                                                @endif
                                                @unless($isDefault)
                                                    <form method="POST" action="{{ route('admin.blog.categories.make-default', $cat->id) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-link text-secondary p-0 small">Make Default</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.blog.categories.destroy', $cat) }}" class="d-inline"
                                                          onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash?', 'Move this category to Trash?', () => this.submit());">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-link text-danger p-0 small cms-action-delete">Trash</button>
                                                    </form>
                                                @endunless
                                                <a href="{{ route('admin.blog.index', ['category' => $cat->slug]) }}" class="d-none"></a>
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
                                        @if($postCount > 0)
                                            <a href="{{ route('admin.blog.index', ['category' => $cat->slug]) }}" class="badge bg-brand-subtle text-brand border text-decoration-none fw-bold px-2 py-1" title="View {{ $postCount }} {{ Str::plural('blog post', $postCount) }}">
                                                {{ $postCount }}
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
let currentTargetField = null;
let currentPreviewImg = null;
let currentPlaceholderBox = null;

function openMediaForField(fieldId, previewId, placeholderId) {
    currentTargetField = document.getElementById(fieldId);
    currentPreviewImg = document.getElementById(previewId);
    currentPlaceholderBox = document.getElementById(placeholderId);

    const mediaModal = document.getElementById('mediaPickerModal');
    if (mediaModal && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(mediaModal).show();
    }
}

function clearMediaField(fieldId, previewId, placeholderId, removeBtnId) {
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

// Media modal selection handler
document.addEventListener('mediaSelected', function (e) {
    if (currentTargetField && e.detail && e.detail.url) {
        currentTargetField.value = e.detail.url;
        if (currentPreviewImg) {
            currentPreviewImg.src = e.detail.url;
            currentPreviewImg.classList.remove('d-none');
        }
        if (currentPlaceholderBox) {
            currentPlaceholderBox.classList.add('d-none');
        }
        const removeBtn = document.getElementById(currentTargetField.id.replace('_image', '') + '-remove-btn');
        if (removeBtn) removeBtn.classList.remove('d-none');

        const mediaModal = document.getElementById('mediaPickerModal');
        if (mediaModal && window.bootstrap) {
            bootstrap.Modal.getInstance(mediaModal)?.hide();
        }
    }
});

function applySuggestion(name, slug, desc, banner, thumb) {
    document.getElementById('cat-name').value = name;
    document.getElementById('cat-slug').value = slug;
    document.getElementById('cat-description').value = desc;

    if (banner) {
        document.getElementById('banner_image').value = banner;
        const bannerImg = document.getElementById('banner-preview');
        bannerImg.src = banner;
        bannerImg.classList.remove('d-none');
        document.getElementById('banner-placeholder').classList.add('d-none');
        document.getElementById('banner-remove-btn').classList.remove('d-none');
    }
    if (thumb) {
        document.getElementById('thumbnail_image').value = thumb;
        const thumbImg = document.getElementById('thumbnail-preview');
        thumbImg.src = thumb;
        thumbImg.classList.remove('d-none');
        document.getElementById('thumbnail-placeholder').classList.add('d-none');
        document.getElementById('thumbnail-remove-btn').classList.remove('d-none');
    }
}
</script>
@endsection


