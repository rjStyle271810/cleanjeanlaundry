@extends('layouts.admin')

@section('title', 'Media Library & File Manager')
@section('page-title', 'Media Library')

@section('content')
<section class="apex-card media-workspace">
    <div class="media-workspace-toolbar">
        @include('admin.media.tabs', ['activeView' => $trash ? 'trash' : ($initialTab ?? 'library'), 'initialTab' => $initialTab ?? 'library'])
        <form method="GET" action="{{ route('admin.media.index') }}" class="d-flex gap-2" id="mediaSearchForm">
            @if($trash)
                <input type="hidden" name="view" value="trash">
            @endif
            <input type="hidden" name="type" value="{{ $type }}">
            <input type="search" name="search" class="form-control form-control-sm" aria-label="Search media" placeholder="Search media..." value="{{ $search }}">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
        </form>
    </div>

    @unless($trash)
        <div id="mediaUploadsPane" class="p-4 {{ ($initialTab ?? 'library') === 'uploads' ? '' : 'd-none' }}">
            <form method="POST" action="{{ route('admin.media.store') }}" data-import-url="{{ route('admin.media.import-image') }}" enctype="multipart/form-data" id="uploadMediaForm">
                @csrf
                <div class="upload-dropzone media-upload-zone p-5 d-flex flex-column align-items-center justify-content-center text-center" id="dropzoneBox">
                    <div class="mb-3">
                        <span class="rounded-circle bg-brand-subtle text-brand d-inline-flex p-4">
                            <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                        </span>
                    </div>
                    <h5 class="fw-bold mb-1">Drop files or a browser image here</h5>
                    <p class="text-muted mb-2">Images, PDFs, video, and audio. JPEG and PNG images are converted to WebP.</p>
                    <p class="text-muted small mb-4">Paste a copied image with Ctrl+V (&#8984;V on Mac). Max 50 MB per file. Multiple files supported.</p>
                    <input type="file" name="file" id="mediaFileInput" class="d-none" multiple>
                    <button type="button" class="btn btn-brand px-4 py-2" onclick="document.getElementById('mediaFileInput').click()">
                        <i class="fa-solid fa-folder-open me-2"></i>Browse files
                    </button>
                </div>
            </form>
            <div id="uploadBatchSummary" class="alert alert-info d-none align-items-center justify-content-between mt-3 mb-2 py-2 px-3 small fw-semibold"></div>
            <ul id="uploadQueue" aria-label="Upload progress" class="list-unstyled mt-2 mb-0"></ul>
        </div>
    @endunless

    <div id="mediaLibraryPane" class="{{ ($initialTab ?? 'library') === 'uploads' && !$trash ? 'd-none' : '' }}">
    <div class="media-workspace-filters">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 class="h6 mb-0">{{ $trash ? 'Trashed files' : 'All files' }}</h2>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form method="GET" action="{{ route('admin.media.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    @if($trash)<input type="hidden" name="view" value="trash">@endif
                    @if($search)<input type="hidden" name="search" value="{{ $search }}">@endif
                    <select name="type" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="Filter by media type">
                        @foreach(['all' => 'All media items', 'images' => 'Images', 'video' => 'Video', 'audio' => 'Audio', 'documents' => 'Documents'] as $key => $label)
                            <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="date" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="Filter by date">
                        <option value="all" @selected(($date ?? 'all') === 'all')>All dates</option>
                        @foreach(($dateOptions ?? collect()) as $dVal => $dLabel)
                            <option value="{{ $dVal }}" @selected(($date ?? 'all') === $dVal)>{{ $dLabel }}</option>
                        @endforeach
                    </select>
                </form>
                <button type="button" class="btn btn-sm btn-outline-brand" id="toggleMediaBulkSelect" onclick="toggleMediaBulkMode()">Bulk select</button>
                @include('admin.partials.screen-options', ['screenId' => 'media', 'mode' => 'button'])
            </div>
        </div>
        @include('admin.partials.screen-options', [
            'screenId' => 'media',
            'mode' => 'panel',
            'columns' => ['title' => 'Title', 'dimensions' => 'Dimensions / Size'],
            'showPerPage' => true,
            'perPage' => $mediaItems->perPage(),
        ])
        <nav aria-label="Filter by file type" class="d-flex flex-wrap gap-1">
            @foreach(['all' => 'All files', 'images' => 'Images', 'video' => 'Video', 'audio' => 'Audio', 'documents' => 'Documents'] as $key => $label)
                <a href="{{ route('admin.media.index', ['type' => $key, 'date' => ($date ?? 'all') !== 'all' ? $date : null, 'view' => $trash ? 'trash' : null, 'search' => $search]) }}"
                   class="btn btn-sm {{ $type === $key ? 'btn-brand' : 'btn-outline-secondary' }}"
                   @if($type === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </div>

@php
    $selectedMedia = null;
    if (!empty($selectedId)) {
        $selectedMedia = $mediaItems->firstWhere('id', (int) $selectedId);
    }
    $firstMedia = $selectedMedia ?? $mediaItems->first();
@endphp

<!-- Main Media Library Grid (Full Width; Details open in modal) -->
<div class="media-workspace-body media-workspace-body-full">
    <!-- Grid Column (Left) -->
    <div class="media-workspace-gallery">
        <div>

            <div class="apex-card-body p-3">
                @if($mediaItems->isEmpty())
                    <div class="text-center py-5">
                        <p class="text-muted m-0">{{ $trash ? 'No files in Trash match your filters.' : 'No files match your filters.' }}</p>
                    </div>
                @else
                    <form id="bulkMediaForm" method="POST"
                          action="{{ $trash ? route('admin.media.bulk-restore') : route('admin.media.bulk-destroy') }}"
                          class="d-none flex-wrap align-items-center gap-3 mb-3">
                        @csrf
                        <input type="hidden" name="_method" id="bulkMediaMethod" value="{{ $trash ? 'PATCH' : 'DELETE' }}">
                        <label class="d-inline-flex align-items-center gap-2 small">
                            <input class="form-check-input mt-0" type="checkbox" id="selectAllMedia">
                            Select all on this page
                        </label>
                        @if($trash)
                            <button type="button" class="btn btn-sm btn-outline-success" id="bulkRestoreMedia" disabled>
                                Restore selected
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="bulkForceDeleteMedia" disabled>
                                Delete permanently
                            </button>
                        @else
                            <button type="submit" class="btn btn-sm btn-outline-danger" id="bulkTrashMedia" disabled>
                                Move selected to Trash
                            </button>
                        @endif
                        <span class="small text-muted" id="bulkMediaCount" role="status"></span>
                    </form>
                    <div class="media-picker-grid" id="mediaGrid" data-screen-table="media">
                        @foreach($mediaItems as $media)
                            @php $isSelected = $selectedMedia && $selectedMedia->id === $media->id; @endphp
                            <div class="media-grid-tile">
                                <label class="media-grid-checkbox">
                                    <input class="form-check-input mt-0" type="checkbox" form="bulkMediaForm"
                                           name="ids[]" value="{{ $media->id }}"
                                           aria-label="Select {{ $media->title ?: $media->original_name }}">
                                </label>
                                <button type="button" class="media-card-item media-picker-item w-100 h-100 {{ $isSelected ? 'active-selected' : '' }}" 
                                     id="media-card-{{ $media->id }}"
                                     data-media-id="{{ $media->id }}"

                                     onclick="selectMediaItem({{ Illuminate\Support\Js::from($media) }}, this)">
                                    <div class="media-picker-image rounded mb-2">
                                        @if($media->is_image)
                                            <img src="{{ $media->url }}" alt="{{ $media->alt_text }}" class="media-library-thumbnail" loading="lazy">
                                        @else
                                            <span class="badge text-bg-secondary">File</span>
                                        @endif
                                    </div>
                                    <div data-screen-col="title" class="text-truncate fw-semibold small media-card-title" title="{{ $media->title }}">{{ $media->title }}</div>
                                    <small data-screen-col="dimensions" class="text-muted d-block" style="font-size: 0.7rem;">{{ $media->dimensions ?? $media->formatted_size }}</small>
                                </button>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 d-flex justify-content-center" id="mediaPaginationWrap">
                        {{ $mediaItems->onEachSide(1)->links('vendor.pagination.admin') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
</div>{{-- /#mediaLibraryPane --}}
</section>

<!-- Attachment Details Modal (rjStyle-style Full Modal for Media Library) -->
<div class="modal fade" id="mediaDetailsModal" tabindex="-1" aria-labelledby="mediaDetailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 92vw; width: 92vw;">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: var(--radius-lg); height: 86vh;">
            <div class="modal-header px-4 py-2 border-bottom bg-white">
                <div class="d-flex align-items-center gap-2">
                    <h5 class="modal-title fw-bold mb-0" id="mediaDetailsModalLabel">Attachment details</h5>
                    <span class="badge bg-light text-muted border" id="detailIdBadge">#{{ $firstMedia ? $firstMedia->id : '' }}</span>
                </div>
                <div class="d-flex align-items-center ms-auto">
                    <div class="btn-group btn-group-sm me-2" role="group" aria-label="Navigate attachments">
                        <button type="button" class="btn btn-outline-secondary px-3" id="detailPrevBtn" title="Previous item" aria-label="Previous item">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        <button type="button" class="btn btn-outline-secondary px-3" id="detailNextBtn" title="Next item" aria-label="Next item">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 h-100 overflow-hidden" id="detailsContainer">
                @if($firstMedia)
                    <div class="row g-0 h-100">
                        <div class="col-lg-8 d-flex flex-column align-items-center justify-content-center p-4 bg-white h-100" style="overflow-y: auto;">
                            <div class="text-center d-flex align-items-center justify-content-center w-100" style="min-height: 280px; max-height: 62vh;">
                                <span id="detailPreviewFile" class="badge text-bg-secondary fs-6" @if($firstMedia->is_image) hidden @endif>File</span>
                                <img @if($firstMedia->is_image) src="{{ $firstMedia->url }}" @else hidden @endif id="detailPreviewImg" alt="{{ $firstMedia->alt_text }}" class="img-fluid rounded shadow-sm" style="max-height: 60vh; object-fit: contain;">
                            </div>
                            @unless($trash)
                                <div class="mt-3 text-center" id="detailCropBtnContainer" style="{{ $firstMedia->is_image ? '' : 'display: none;' }}">
                                    <a href="{{ route('admin.media.crop', $firstMedia) }}" id="detailCropBtn" data-skip-unsaved-check class="btn btn-sm btn-outline-secondary px-3">
                                        <i class="fa-solid fa-crop-simple me-1"></i> Edit / Crop Image
                                    </a>
                                    <form method="POST" action="{{ route('admin.media.restore-original', $firstMedia) }}" id="restoreOriginalForm" class="mt-2" style="{{ $firstMedia->original_backup_path ? '' : 'display: none;' }}">
                                        @csrf
                                        <button type="submit" class="btn btn-link btn-sm text-secondary p-0 text-decoration-none" id="restoreOriginalBtn">
                                            <i class="fa-solid fa-rotate-left me-1"></i> Restore original image
                                        </button>
                                    </form>
                                </div>
                            @endunless
                        </div>

                        <div class="col-lg-4 border-start bg-light p-4 h-100" style="overflow-y: auto;">
                            <div class="small text-muted pb-3 mb-3 border-bottom d-grid gap-1">
                                <div><strong class="text-dark">Uploaded on:</strong> <span id="detailUploadedOn">{{ optional($firstMedia->created_at)->format('F j, Y') }}</span></div>
                                <div class="text-break"><strong class="text-dark">File name:</strong> <span id="detailFilename">{{ $firstMedia->filename }}</span></div>
                                <div><strong class="text-dark">File type:</strong> <span id="detailMimeType">{{ $firstMedia->mime_type }}</span></div>
                                <div><strong class="text-dark">Details:</strong> <span id="detailMeta">{{ $firstMedia->dimensions ?? 'File' }} &bull; {{ $firstMedia->formatted_size }}</span></div>
                            </div>

                            @if($trash)
                                <form method="POST" id="restoreMediaForm" action="{{ route('admin.media.restore', $firstMedia->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-brand" type="submit">Restore file</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.media.update', $firstMedia) }}" id="updateMediaForm">
                                    @csrf
                                    @method('PUT')

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary mb-1">Alternative Text</label>
                                        <textarea class="form-control form-control-sm" name="alt_text" id="detailAltInput" rows="3" placeholder="Describe the image for accessibility and SEO">{{ $firstMedia->alt_text }}</textarea>
                                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Describe the image for accessibility. Used for the image <code>alt</code> attribute on the frontend.</small>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary mb-1">Title</label>
                                        <input type="text" class="form-control form-control-sm" name="title" id="detailTitleInput" value="{{ $firstMedia->title }}" required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label small fw-bold text-secondary mb-1">File URL</label>
                                        <input type="text" class="form-control form-control-sm font-monospace mb-2" id="detailUrlInput" value="{{ $firstMedia->url }}" readonly style="font-size: 0.75rem;">
                                        <button class="btn btn-sm btn-outline-secondary" type="button" id="copyUrlBtn" onclick="copyAssetUrl()">
                                            <span id="copyUrlText">Copy URL to clipboard</span>
                                        </button>
                                    </div>

                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                                        <button type="submit" class="btn btn-sm btn-brand px-3" id="saveDetailsBtn">
                                            <span>Save Details</span>
                                        </button>
                                        <div class="d-flex align-items-center gap-2 small">
                                            <a href="{{ $firstMedia->url }}" download class="text-decoration-none text-secondary" id="detailDownloadLink">Download file</a>
                                            <span class="text-muted">|</span>
                                            <button type="button" class="btn btn-sm btn-link text-danger p-0 text-decoration-none" data-bs-toggle="modal" data-bs-target="#deleteMediaConfirmModal" id="triggerDeleteModalBtn">
                                                Move to Trash
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <form method="POST" action="{{ route('admin.media.destroy', $firstMedia) }}" id="deleteMediaForm" class="d-none">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="text-muted small m-0 text-center py-5">No file selected.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Delete Media Confirmation Modal -->
<div class="modal fade" id="deleteMediaConfirmModal" tabindex="-1" aria-labelledby="deleteMediaConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 420px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: var(--radius-lg);">
            <div class="modal-body p-4 text-center">
                <div class="mb-3">
                    <span class="rounded-circle bg-danger-subtle text-danger d-inline-flex p-3">
                        <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    </span>
                </div>
                <h6 class="fw-bold mb-2">Move file to Trash</h6>
                <p class="text-muted small mb-4">Move <strong id="deleteModalFilename" class="text-dark">{{ $firstMedia ? $firstMedia->original_name : 'this file' }}</strong> to Trash? You can restore it later.</p>
                <div class="d-flex gap-2 justify-content-center">
                    <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-danger px-3" id="confirmDeleteBtn" onclick="document.getElementById('deleteMediaForm').submit()">
                        Move to Trash
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container for instant non-blocking feedback -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1095;">
    <div id="mediaToast" class="toast align-items-center text-white border-0 shadow-sm" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2 py-2 px-3">
                <span id="mediaToastIcon" class="fw-bold fs-6">✓</span>
                <span id="mediaToastText" class="small">Action completed successfully.</span>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const mediaBaseUrl = "{{ url('admin/media') }}";
    const bulkForm = document.getElementById('bulkMediaForm');
    if (bulkForm) {
        const selectAll = document.getElementById('selectAllMedia');
        const boxes = [...document.querySelectorAll('input[form="bulkMediaForm"]')];
        const trashButton = document.getElementById('bulkTrashMedia');
        const restoreButton = document.getElementById('bulkRestoreMedia');
        const forceDeleteButton = document.getElementById('bulkForceDeleteMedia');
        const methodInput = document.getElementById('bulkMediaMethod');
        const selectionCount = document.getElementById('bulkMediaCount');
        const grid = document.getElementById('mediaGrid');
        const cards = [...grid.querySelectorAll('.media-card-item')];
        let anchor = Math.max(0, cards.findIndex(card => card.classList.contains('active-selected')));

        const updateSelection = () => {
            const count = boxes.filter(box => box.checked).length;
            selectAll.checked = boxes.length > 0 && count === boxes.length;
            selectAll.indeterminate = count > 0 && count < boxes.length;
            if (trashButton) trashButton.disabled = count === 0;
            if (restoreButton) restoreButton.disabled = count === 0;
            if (forceDeleteButton) forceDeleteButton.disabled = count === 0;
            selectionCount.textContent = count ? count + ' selected' : '';
            if (grid.classList.contains('media-bulk-mode')) {
                cards.forEach((card, i) => card.classList.toggle('active-selected', boxes[i].checked));
            }
        };

        selectAll.addEventListener('change', () => {
            boxes.forEach(box => { box.checked = selectAll.checked; });
            updateSelection();
        });
        boxes.forEach((box, i) => box.addEventListener('change', () => {
            anchor = i;
            updateSelection();
        }));
        grid.addEventListener('click', event => {
            const index = cards.indexOf(event.target.closest('.media-card-item'));
            if (index < 0) return;
            const multi = event.ctrlKey || event.metaKey;
            if (!grid.classList.contains('media-bulk-mode')) {
                if (!multi && !event.shiftKey) {
                    anchor = index;
                    return;
                }
                toggleMediaBulkMode();
                boxes[anchor].checked = true;
            }
            event.stopPropagation();
            if (event.shiftKey) {
                boxes.forEach((box, i) => {
                    const inRange = i >= Math.min(anchor, index) && i <= Math.max(anchor, index);
                    box.checked = inRange || (multi && box.checked);
                });
            } else {
                boxes[index].checked = !boxes[index].checked;
                anchor = index;
            }
            updateSelection();
        }, true);
        restoreButton?.addEventListener('click', () => {
            const count = boxes.filter(box => box.checked).length;
            if (!count) return;
            bulkForm.action = @json(route('admin.media.bulk-restore'));
            if (methodInput) methodInput.value = 'PATCH';
            bulkForm.submit();
        });
        forceDeleteButton?.addEventListener('click', () => {
            const count = boxes.filter(box => box.checked).length;
            if (!count) return;
            showCustomConfirm('Delete selected files permanently?',
                count + ' selected. This will permanently remove the files and cannot be undone.',
                () => {
                    bulkForm.action = @json(route('admin.media.bulk-force-delete'));
                    if (methodInput) methodInput.value = 'DELETE';
                    bulkForm.submit();
                },
                { confirmText: 'Delete permanently' });
        });
        bulkForm.addEventListener('submit', event => {
            event.preventDefault();
            const count = boxes.filter(box => box.checked).length;
            if (count && trashButton) {
                showCustomConfirm('Move selected files to Trash?',
                    count + ' selected. You can restore these files later.',
                    () => bulkForm.submit(),
                    { confirmText: 'Move to Trash' });
            }
        });
        updateSelection();
    }

    let currentSelectedMedia = {!! $selectedMedia ? json_encode($selectedMedia) : 'null' !!};

    function selectMediaItem(media, el) {
        currentSelectedMedia = media;

        // Toggle active border
        document.querySelectorAll('.media-card-item').forEach(card => card.classList.remove('active-selected', 'border-brand'));
        if (el) {
            el.classList.add('active-selected', 'border-brand');
        }

        // Update Details Panel
        const previewImg = document.getElementById('detailPreviewImg');
        const filename = document.getElementById('detailFilename');
        const meta = document.getElementById('detailMeta');
        const titleInput = document.getElementById('detailTitleInput');
        const altInput = document.getElementById('detailAltInput');
        const urlInput = document.getElementById('detailUrlInput');
        const cropBtn = document.getElementById('detailCropBtn');
        const cropBtnContainer = document.getElementById('detailCropBtnContainer');
        const updateForm = document.getElementById('updateMediaForm');
        const deleteForm = document.getElementById('deleteMediaForm');
        const idBadge = document.getElementById('detailIdBadge');
        const deleteModalFilename = document.getElementById('deleteModalFilename');

        if (idBadge) idBadge.textContent = '#' + media.id;
        if (previewImg) {
            previewImg.hidden = !media.is_image;
            document.getElementById('detailPreviewFile').hidden = media.is_image;
            if (media.is_image) {
                previewImg.src = media.url;
            } else {
                previewImg.removeAttribute('src');
            }
            previewImg.alt = media.alt_text || '';
        }
        if (filename) filename.textContent = media.filename || media.original_name;
        if (meta) meta.textContent = (media.dimensions || 'File') + ' • ' + (media.formatted_size || '');
        const mimeEl = document.getElementById('detailMimeType');
        if (mimeEl) mimeEl.textContent = media.mime_type || '';
        const uploadedEl = document.getElementById('detailUploadedOn');
        if (uploadedEl) {
            uploadedEl.textContent = media.created_at
                ? new Date(media.created_at).toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' })
                : '';
        }
        const downloadLink = document.getElementById('detailDownloadLink');
        if (downloadLink) downloadLink.href = media.url;
        if (titleInput) titleInput.value = media.title || '';
        if (altInput) altInput.value = media.alt_text || '';
        if (urlInput) urlInput.value = media.url;
        if (deleteModalFilename) deleteModalFilename.textContent = media.original_name || media.filename;

        if (cropBtnContainer && cropBtn) {
            if (media.is_image || (media.mime_type && media.mime_type.startsWith('image/'))) {
                cropBtnContainer.style.display = 'block';
                cropBtn.href = mediaBaseUrl + '/' + media.id + '/crop';
            } else {
                cropBtnContainer.style.display = 'none';
            }
        }

        const restoreOrigForm = document.getElementById('restoreOriginalForm');
        if (restoreOrigForm) {
            restoreOrigForm.action = mediaBaseUrl + '/' + media.id + '/restore-original';
            restoreOrigForm.style.display = media.original_backup_path ? 'block' : 'none';
        }

        if (updateForm) {
            updateForm.action = mediaBaseUrl + '/' + media.id;
        }
        const restoreForm = document.getElementById('restoreMediaForm');
        if (restoreForm) restoreForm.action = mediaBaseUrl + '/' + media.id + '/restore';
        if (deleteForm) {
            deleteForm.action = mediaBaseUrl + '/' + media.id;
        }

        const cards = [...document.querySelectorAll('#mediaGrid .media-card-item')];
        const idx = el ? cards.indexOf(el) : cards.findIndex(c => c.id === 'media-card-' + media.id);
        const prevBtn = document.getElementById('detailPrevBtn');
        const nextBtn = document.getElementById('detailNextBtn');
        if (prevBtn) {
            prevBtn.disabled = idx <= 0;
            prevBtn.onclick = () => { if (idx > 0) cards[idx - 1].click(); };
        }
        if (nextBtn) {
            nextBtn.disabled = idx === -1 || idx >= cards.length - 1;
            nextBtn.onclick = () => { if (idx >= 0 && idx < cards.length - 1) cards[idx + 1].click(); };
        }

        const detailsModalEl = document.getElementById('mediaDetailsModal');
        if (detailsModalEl && typeof bootstrap !== 'undefined') {
            bootstrap.Modal.getOrCreateInstance(detailsModalEl).show();
        }
    }

    @if(!empty($selectedId) && $selectedMedia)
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.getElementById('media-card-{{ $selectedMedia->id }}');
        if (el) el.click();
    });
    @endif

    function showMediaToast(message, type = 'success') {
        const toastEl = document.getElementById('mediaToast');
        const textEl = document.getElementById('mediaToastText');
        const iconEl = document.getElementById('mediaToastIcon');
        if (!toastEl) return;

        toastEl.className = 'toast align-items-center border-0 shadow-sm text-white ' + 
            (type === 'success' ? 'bg-success' : (type === 'error' ? 'bg-danger' : 'bg-dark'));
        textEl.textContent = message;
        iconEl.textContent = type === 'success' ? '✓' : (type === 'error' ? '⚠' : 'ℹ');

        const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3500 });
        toast.show();
    }

    function copyAssetUrl() {
        const input = document.getElementById('detailUrlInput');
        const copyBtn = document.getElementById('copyUrlBtn');
        const copyText = document.getElementById('copyUrlText');

        if (!input || !input.value) return;

        navigator.clipboard.writeText(input.value).then(() => {
            if (copyText && copyBtn) {
                const originalText = copyText.textContent;
                copyText.textContent = 'Copied!';
                copyBtn.classList.remove('btn-outline-secondary');
                copyBtn.classList.add('btn-success', 'text-white');

                setTimeout(() => {
                    copyText.textContent = originalText;
                    copyBtn.classList.remove('btn-success', 'text-white');
                    copyBtn.classList.add('btn-outline-secondary');
                }, 2000);
            }
            showMediaToast('File URL copied to clipboard!', 'info');
        }).catch(() => {
            // Fallback for older browsers
            input.select();
            document.execCommand('copy');
            showMediaToast('File URL copied to clipboard!', 'info');
        });
    }

    // AJAX Form Submit for updateMediaForm
    document.addEventListener('DOMContentLoaded', function () {
        const updateForm = document.getElementById('updateMediaForm');
        if (updateForm) {
            updateForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                const submitBtn = document.getElementById('saveDetailsBtn');
                const originalHtml = submitBtn ? submitBtn.innerHTML : 'Save Details';

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Saving...';
                }

                const formData = new FormData(updateForm);
                const actionUrl = updateForm.action;

                try {
                    const response = await fetch(actionUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        body: formData
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        // Update active media model in memory
                        if (currentSelectedMedia && data.media) {
                            currentSelectedMedia.title = data.media.title;
                            currentSelectedMedia.alt_text = data.media.alt_text;
                        }

                        // Update DOM in place (card title & card img alt)
                        if (data.media && data.media.id) {
                            const card = document.getElementById('media-card-' + data.media.id);
                            if (card) {
                                const titleEl = card.querySelector('.media-card-title');
                                if (titleEl) {
                                    titleEl.textContent = data.media.title;
                                    titleEl.setAttribute('title', data.media.title);
                                }
                                const imgEl = card.querySelector('img');
                                if (imgEl) {
                                    imgEl.setAttribute('alt', data.media.alt_text || '');
                                }
                            }
                        }

                        // Reset form dirty state so unsaved changes modal doesn't fire
                        if (typeof isFormDirty !== 'undefined') {
                            isFormDirty = false;
                        }

                        // Show custom non-blocking toast
                        showMediaToast('Attachment details updated successfully!', 'success');
                    } else {
                        const msg = (data && data.message) ? data.message : 'Error updating attachment details.';
                        showMediaToast(msg, 'error');
                    }
                } catch (err) {
                    console.error('AJAX save failed, falling back to standard submit:', err);
                    updateForm.submit();
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalHtml;
                    }
                }
            });
        }
    });
</script>
<style>
    .media-card-item.active-selected {
        border-color: var(--brand-ink) !important;
        box-shadow: 0 0 0 2px var(--brand-ink), 0 6px 16px rgba(255, 63, 108, 0.14);
        background: color-mix(in srgb, var(--brand-ink) 5%, #fff);
    }
    #mediaGrid:not(.media-bulk-mode) .media-grid-checkbox {
        display: none !important;
    }
</style>
<script>
    function toggleMediaBulkMode() {
        const grid = document.getElementById('mediaGrid');
        const form = document.getElementById('bulkMediaForm');
        const btn = document.getElementById('toggleMediaBulkSelect');
        if (!grid || !form || !btn) return;
        const active = grid.classList.toggle('media-bulk-mode');
        form.classList.toggle('d-none', !active);
        form.classList.toggle('d-flex', active);
        btn.textContent = active ? 'Cancel' : 'Bulk select';
        btn.classList.toggle('btn-outline-brand', !active);
        btn.classList.toggle('btn-outline-secondary', active);
        grid.querySelectorAll('.media-card-item').forEach(card => {
            card.classList.remove('border-brand');
            card.classList.toggle('active-selected', !active && Number(card.dataset.mediaId) === currentSelectedMedia?.id);
        });
        if (!active) {
            const selectAll = document.getElementById('selectAllMedia');
            if (selectAll) selectAll.checked = selectAll.indeterminate = false;
            grid.querySelectorAll('input[name="ids[]"]').forEach(cb => { cb.checked = false; });
            const trashBtn = document.getElementById('bulkTrashMedia');
            if (trashBtn) trashBtn.disabled = true;
            const countEl = document.getElementById('bulkMediaCount');
            if (countEl) countEl.textContent = '';
        }
    }

    window.switchMediaTab = function (tab) {
        const libPane = document.getElementById('mediaLibraryPane');
        const upPane = document.getElementById('mediaUploadsPane');
        const libBtn = document.getElementById('mediaTabLibraryBtn');
        const upBtn = document.getElementById('mediaTabUploadsBtn');
        const searchForm = document.getElementById('mediaSearchForm');
        if (!libPane || !upPane) return;

        const showUploads = tab === 'uploads';
        libPane.classList.toggle('d-none', showUploads);
        upPane.classList.toggle('d-none', !showUploads);
        if (searchForm) searchForm.classList.toggle('d-none', showUploads);
        if (libBtn) libBtn.setAttribute('aria-selected', showUploads ? 'false' : 'true');
        if (upBtn) upBtn.setAttribute('aria-selected', showUploads ? 'true' : 'false');

        const url = new URL(window.location.href);
        if (showUploads) {
            url.searchParams.set('view', 'uploads');
        } else {
            url.searchParams.delete('view');
        }
        window.history.replaceState({}, '', url);
    };

    document.querySelectorAll('[data-media-tab]').forEach(btn => {
        btn.addEventListener('click', () => window.switchMediaTab(btn.dataset.mediaTab));
    });

    // AJAX Pagination for Media Library (updates URL with pushState so refresh keeps current page)
    async function loadMediaPageAjax(url, pushHistory = true) {
        const gallery = document.querySelector('.media-workspace-gallery');
        const grid = document.getElementById('mediaGrid');
        const pagWrap = document.getElementById('mediaPaginationWrap');
        if (!gallery || !grid || !pagWrap) return;

        grid.style.opacity = '0.5';
        try {
            const res = await fetch(url, { headers: { 'Accept': 'text/html' } });
            const html = await res.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nextGrid = doc.getElementById('mediaGrid');
            const nextPag = doc.getElementById('mediaPaginationWrap');
            if (nextGrid) grid.innerHTML = nextGrid.innerHTML;
            if (nextPag) pagWrap.innerHTML = nextPag.innerHTML;
            if (pushHistory) window.history.pushState({ mediaAjaxPage: url }, '', url);
            gallery.scrollTo({ top: 0, behavior: 'smooth' });
        } finally {
            grid.style.opacity = '1';
        }
    }

    document.addEventListener('click', (e) => {
        const link = e.target.closest('#mediaPaginationWrap a.page-link');
        if (!link) return;
        e.preventDefault();
        loadMediaPageAjax(link.href, true);
    });

    window.addEventListener('popstate', () => {
        if (document.getElementById('mediaPaginationWrap')) {
            loadMediaPageAjax(window.location.href, false);
        }
    });

    window.createUploadSkeletonTile = function (fileName) {
        let grid = document.getElementById('mediaGrid');
        if (!grid) {
            const galleryBody = document.querySelector('.media-workspace-gallery .apex-card-body');
            if (!galleryBody) return null;
            galleryBody.innerHTML = `<div class="media-picker-grid" id="mediaGrid" data-screen-table="media"></div>`;
            grid = document.getElementById('mediaGrid');
        }

        const tile = document.createElement('div');
        tile.className = 'media-grid-tile';
        const safeName = (fileName || 'Uploading...').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        tile.innerHTML = `
            <div class="media-card-item media-picker-item w-100 h-100 d-flex flex-column justify-content-between p-2" style="pointer-events: none;">
                <div class="media-picker-image rounded mb-2 d-flex flex-column align-items-center justify-content-center p-2 bg-light placeholder-glow">
                    <span class="placeholder w-100 h-100 rounded opacity-25" style="min-height: 70px;"></span>
                    <div class="w-100 px-2 mt-2">
                        <div class="progress" style="height: 6px;">
                            <div class="progress-bar progress-bar-striped progress-bar-animated bg-brand" role="progressbar" style="width: 10%;"></div>
                        </div>
                    </div>
                </div>
                <div class="text-truncate fw-semibold small media-card-title">${safeName}</div>
                <small class="text-muted d-block upload-tile-status" style="font-size: 0.7rem;">Queued</small>
            </div>
        `;
        grid.prepend(tile);

        const barEl = tile.querySelector('.progress-bar');
        const titleEl = tile.querySelector('.media-card-title');
        const statusEl = tile.querySelector('.upload-tile-status');

        return {
            update(label, percent) {
                if (statusEl) statusEl.textContent = label + (percent == null ? '' : ' ' + percent + '%');
                if (barEl) barEl.style.width = (percent == null ? 65 : Math.max(8, percent)) + '%';
            },
            setName(name) {
                if (titleEl) titleEl.textContent = name;
            },
            resolve(media) {
                const thumbHtml = media.is_image
                    ? `<img src="${media.url}" alt="${(media.alt_text || '').replace(/"/g, '&quot;')}" class="media-library-thumbnail" loading="lazy">`
                    : `<span class="badge text-bg-secondary">File</span>`;
                const safeTitle = (media.title || media.original_name || 'File').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                tile.innerHTML = `
                    <label class="media-grid-checkbox">
                        <input class="form-check-input mt-0" type="checkbox" form="bulkMediaForm" name="ids[]" value="${media.id}">
                    </label>
                    <button type="button" class="media-card-item media-picker-item w-100 h-100" id="media-card-${media.id}" data-media-id="${media.id}">
                        <div class="media-picker-image rounded mb-2">${thumbHtml}</div>
                        <div data-screen-col="title" class="text-truncate fw-semibold small media-card-title">${safeTitle}</div>
                        <small data-screen-col="dimensions" class="text-muted d-block" style="font-size: 0.7rem;">${media.dimensions || media.formatted_size || ''}</small>
                    </button>
                `;
                const btn = tile.querySelector('button.media-card-item');
                btn.addEventListener('click', () => selectMediaItem(media, btn));
                selectMediaItem(media, btn);
            },
            fail(msg) {
                if (barEl) {
                    barEl.classList.remove('progress-bar-animated', 'bg-brand');
                    barEl.classList.add('bg-danger');
                    barEl.style.width = '100%';
                }
                if (statusEl) {
                    statusEl.textContent = msg || 'Upload failed';
                    statusEl.classList.remove('text-muted');
                    statusEl.classList.add('text-danger');
                }
            }
        };
    };
</script>
@unless($trash)
    <script src="{{ asset('assets/admin/js/media-uploads.js') }}?v={{ filemtime(public_path('assets/admin/js/media-uploads.js')) }}" defer></script>
@endunless
@endpush
@endsection
