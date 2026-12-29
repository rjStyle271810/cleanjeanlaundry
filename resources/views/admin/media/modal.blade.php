<div class="modal fade" id="mediaPickerModal" tabindex="-1" aria-labelledby="mediaPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 90vw; width: 90vw;">
        <div class="modal-content" style="height: 88vh; min-height: 540px;">
            <div class="modal-header px-4">
                <h2 class="modal-title h5" id="mediaPickerModalLabel">Choose an image</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 d-flex flex-column overflow-hidden">
                @php
                    $libraryMedia = \App\Models\Media::latest()->get()
                        ->filter(fn ($media) => Str::startsWith($media->path, ['http://', 'https://']) || is_file(public_path($media->path)));
                    $modalDateOptions = $libraryMedia->mapWithKeys(function ($m) {
                        $ym = optional($m->created_at)->format('Y-m');
                        return $ym ? [$ym => optional($m->created_at)->format('F Y')] : [];
                    })->unique();
                @endphp
                <section class="media-workspace border-0 shadow-none d-flex flex-column flex-grow-1 overflow-hidden">
                    <div class="media-workspace-toolbar">
                        <nav class="media-workspace-tabs" aria-label="Media views">
                            <a href="javascript:void(0)" id="modalTabUploads" onclick="switchModalMediaTab('uploads')">Uploads</a>
                            <a href="javascript:void(0)" id="modalTabLibrary" aria-current="page" onclick="switchModalMediaTab('library')">Media Library</a>
                        </nav>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted me-1" id="modalMediaCount" aria-live="polite"></span>
                            <input type="search" id="modalMediaSearch" class="form-control form-control-sm" aria-label="Search media"
                                   placeholder="Search media..." style="width: 15rem;">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="modalMediaSearchBtn">Search</button>
                        </div>
                    </div>

                    <div class="p-4 flex-grow-1 flex-column" id="modalUploadsPane" hidden>
                        <div class="upload-dropzone media-upload-zone media-picker-upload p-5 flex-grow-1 d-flex flex-column align-items-center justify-content-center text-center" id="mediaPickerUpload">
                            <input type="file" id="mediaPickerFile" accept=".jpg,.jpeg,.png,.webp" hidden>
                            <div class="mb-2">
                                <span class="rounded-circle bg-brand-subtle text-brand d-inline-flex p-3">
                                    <i class="fa-solid fa-cloud-arrow-up fa-lg"></i>
                                </span>
                            </div>
                            <h6 class="fw-bold mb-1">Drag and drop a file to upload</h6>
                            <p class="text-muted small mb-2" id="mediaPickerUploadHelp">JPEG, PNG, and WebP. JPEG and PNG images are converted to WebP.</p>
                            <p class="text-muted small mb-3" style="font-size: 0.75rem;" id="mediaPickerUploadLimit">Max 5 MB per image</p>
                            <button type="button" class="btn btn-sm btn-outline-brand px-3" id="mediaPickerBrowse">Browse files</button>
                            <p class="small mt-2 mb-0" id="mediaPickerUploadStatus" role="status" hidden></p>
                        </div>
                    </div>

                    <div id="modalLibraryPane" class="d-flex flex-column flex-grow-1 overflow-hidden">
                    <div class="media-workspace-filters">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <h3 class="h6 mb-0">All files</h3>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <select id="modalMediaTypeSelect" class="form-select form-select-sm" style="width: auto;" aria-label="Filter by media type">
                                    <option value="all">All media items</option>
                                    <option value="images">Images</option>
                                    <option value="video">Video</option>
                                    <option value="audio">Audio</option>
                                    <option value="documents">Documents</option>
                                </select>
                                <select id="modalMediaDateSelect" class="form-select form-select-sm" style="width: auto;" aria-label="Filter by date">
                                    <option value="all">All dates</option>
                                    @foreach($modalDateOptions as $dVal => $dLabel)
                                        <option value="{{ $dVal }}">{{ $dLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <nav aria-label="Filter by file type" class="d-flex flex-wrap gap-1" id="modalMediaTypePills">
                            @foreach(['all' => 'All files', 'images' => 'Images', 'video' => 'Video', 'audio' => 'Audio', 'documents' => 'Documents'] as $key => $label)
                                <button type="button" data-media-type="{{ $key }}"
                                        class="btn btn-sm {{ $key === 'all' ? 'btn-brand' : 'btn-outline-secondary' }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </nav>
                    </div>

                    <div class="media-workspace-body flex-grow-1 overflow-hidden">
                        <div class="media-workspace-gallery p-3">
                            <div class="media-picker-grid" id="modalMediaGrid">
                                @foreach ($libraryMedia as $image)
                                    @php
                                        $mime = (string) ($image->mime_type ?? '');
                                        $typeGroup = str_starts_with($mime, 'image/') ? 'images'
                                            : (str_starts_with($mime, 'video/') ? 'video'
                                            : (str_starts_with($mime, 'audio/') ? 'audio' : 'documents'));
                                        $ym = optional($image->created_at)->format('Y-m') ?? '';
                                    @endphp
                                    <button type="button" class="media-picker-item"
                                            data-title="{{ Str::lower($image->title.' '.$image->original_name) }}"
                                            data-type-group="{{ $typeGroup }}"
                                            data-date-ym="{{ $ym }}"
                                            data-path="{{ $image->path }}" data-url="{{ $image->url }}"
                                            data-id="{{ $image->id }}" data-name="{{ $image->original_name }}"
                                            data-media-title="{{ $image->title }}" data-alt="{{ $image->alt_text }}">
                                        <span class="media-picker-image">
                                            <span class="media-multi-badge" aria-hidden="true"><i class="fa-solid fa-check"></i></span>
                                            @if($typeGroup === 'images')
                                                <img src="{{ $image->url }}" alt="" loading="lazy">
                                            @else
                                                <i class="fa-solid {{ $typeGroup === 'video' ? 'fa-film' : ($typeGroup === 'audio' ? 'fa-music' : 'fa-file-lines') }} fa-2x text-muted"></i>
                                            @endif
                                        </span>
                                        <span class="media-picker-title">{{ $image->title ?: $image->original_name }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <div class="text-center py-5" id="modalMediaEmpty" hidden>
                                <p class="text-muted m-0">No files match your filters.</p>
                            </div>
                        </div>

                        <aside class="media-workspace-details p-3 border-start" aria-label="Attachment details" style="min-width: 280px;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="small fw-bold text-uppercase text-muted">ATTACHMENT DETAILS</span>
                                <span class="badge bg-light text-muted border" id="pickerDetailsIdBadge">#</span>
                            </div>
                            <div class="text-center text-muted py-5 small" id="pickerDetailsEmpty">
                                No file selected.
                            </div>
                            <div id="pickerDetails" hidden>
                                <img class="d-block rounded w-100 mb-2" id="pickerDetailsImage" alt="" style="max-height: 180px; object-fit: contain; background: #f8fafc;">
                                <p class="small text-muted text-break mb-2" id="pickerDetailsName"></p>
                                <label class="form-label fw-semibold small" for="pickerTitle">Title</label>
                                <input class="form-control form-control-sm mb-2" id="pickerTitle" maxlength="255">
                                <label class="form-label fw-semibold small" for="pickerAlt">Alternative text</label>
                                <textarea class="form-control form-control-sm mb-2" id="pickerAlt" maxlength="255" rows="3"></textarea>
                                <label class="form-label fw-semibold small" for="pickerFileUrl">File URL</label>
                                <input type="text" class="form-control form-control-sm font-monospace mb-2" id="pickerFileUrl" readonly style="font-size: 0.75rem;">
                                <button class="btn btn-outline-secondary btn-sm mb-3" id="pickerCopyUrlBtn" type="button">Copy URL to clipboard</button>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <button class="btn btn-brand btn-sm" id="pickerSave" type="button">Save details</button>
                                    <button class="btn btn-link btn-sm text-danger p-0 text-decoration-none" id="pickerDelete" type="button">Move to Trash</button>
                                </div>
                                <p id="pickerDetailsStatus" class="small mt-2 mb-0" role="status"></p>
                            </div>
                        </aside>
                    </div>
                    </div>{{-- /#modalLibraryPane --}}
                </section>
            </div>
            <div class="modal-footer px-4">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-brand" id="pickerUse" disabled>Use image</button>
            </div>
        </div>
    </div>
</div>

<script>
    const mediaPicker = document.getElementById('mediaPickerModal');
    const mediaSearch = document.getElementById('modalMediaSearch');
    const mediaItems = [...mediaPicker.querySelectorAll('.media-picker-item')];
    const mediaGrid = document.getElementById('modalMediaGrid');
    const uploadArea = document.getElementById('mediaPickerUpload');
    const uploadStatus = document.getElementById('mediaPickerUploadStatus');
    const uploadFile = document.getElementById('mediaPickerFile');
    const browseButton = document.getElementById('mediaPickerBrowse');
    const details = document.getElementById('pickerDetails');
    const detailsEmpty = document.getElementById('pickerDetailsEmpty');
    const detailsIdBadge = document.getElementById('pickerDetailsIdBadge');
    const detailsTitle = document.getElementById('pickerTitle');
    const detailsAlt = document.getElementById('pickerAlt');
    const detailsStatus = document.getElementById('pickerDetailsStatus');
    const saveDetails = document.getElementById('pickerSave');
    const deleteDetails = document.getElementById('pickerDelete');
    const useImage = document.getElementById('pickerUse');
    const typeSelect = document.getElementById('modalMediaTypeSelect');
    const dateSelect = document.getElementById('modalMediaDateSelect');
    const typePills = [...document.querySelectorAll('#modalMediaTypePills [data-media-type]')];
    const searchBtn = document.getElementById('modalMediaSearchBtn');
    const mediaLibraryUrl = @json(route('admin.media.index'));
    let selectedItem = null;
    let pickerSession = 0;
    let multiMode = false;
    let allowFiles = false;
    let multiSelected = new Map();
    let multiOnConfirm = null;

    function syncMultiUseButton() {
        if (!multiMode) return;
        const count = multiSelected.size;
        useImage.textContent = count > 0 ? `Use selected (${count})` : 'Update selection';
        useImage.disabled = false;
    }

    function toggleMultiItem(item) {
        const path = item.dataset.path;
        if (multiSelected.has(path)) {
            multiSelected.delete(path);
            item.classList.remove('is-multi-selected');
        } else {
            multiSelected.set(path, {
                path,
                url: item.dataset.url,
                title: item.dataset.mediaTitle || item.dataset.name,
                alt: item.dataset.alt || '',
            });
            item.classList.add('is-multi-selected');
        }
        syncMultiUseButton();
    }

    function inspectImage(item) {
        selectedItem = item;
        details.hidden = !item;
        if (detailsEmpty) detailsEmpty.hidden = Boolean(item);
        if (detailsIdBadge) detailsIdBadge.textContent = item ? ('#' + item.dataset.id) : '#';
        if (!multiMode) {
            useImage.disabled = !item;
        } else {
            syncMultiUseButton();
        }
        detailsStatus.textContent = '';
        mediaItems.forEach(image => {
            image.classList.toggle('is-current-image', image === item);
            image.setAttribute('aria-pressed', String(image === item));
        });
        if (!item) return;
        const imgEl = document.getElementById('pickerDetailsImage');
        if (item.dataset.typeGroup && item.dataset.typeGroup !== 'images') {
            imgEl.hidden = true;
        } else {
            imgEl.hidden = false;
            imgEl.src = item.dataset.url;
        }
        document.getElementById('pickerDetailsName').textContent = item.dataset.name;
        detailsTitle.value = item.dataset.mediaTitle;
        detailsAlt.value = item.dataset.alt;
        const fileUrlEl = document.getElementById('pickerFileUrl');
        if (fileUrlEl) fileUrlEl.value = item.dataset.url || '';
    }

    document.getElementById('pickerCopyUrlBtn')?.addEventListener('click', () => {
        const urlInput = document.getElementById('pickerFileUrl');
        const btn = document.getElementById('pickerCopyUrlBtn');
        if (!urlInput || !urlInput.value) return;
        const onCopied = () => {
            if (!btn) return;
            const orig = btn.textContent;
            btn.textContent = 'Copied!';
            btn.classList.remove('btn-outline-secondary');
            btn.classList.add('btn-success', 'text-white');
            setTimeout(() => {
                btn.textContent = orig;
                btn.classList.remove('btn-success', 'text-white');
                btn.classList.add('btn-outline-secondary');
            }, 1500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(urlInput.value).then(onCopied);
        } else {
            urlInput.select();
            document.execCommand('copy');
            onCopied();
        }
    });

    useImage.addEventListener('click', () => {
        if (multiMode) {
            const itemsList = Array.from(multiSelected.values());
            const cb = multiOnConfirm;
            const hide = () => bootstrap.Modal.getInstance(mediaPicker)?.hide();
            if (pickerShown) hide();
            else mediaPicker.addEventListener('shown.bs.modal', hide, { once: true });
            if (typeof cb === 'function') cb(itemsList);
            return;
        }
        if (selectedItem) selectMediaForInput(selectedItem.dataset.path, selectedItem.dataset.url);
    });

    window.switchModalMediaTab = function(tab) {
        const libPane = document.getElementById('modalLibraryPane');
        const upPane = document.getElementById('modalUploadsPane');
        const libTab = document.getElementById('modalTabLibrary');
        const upTab = document.getElementById('modalTabUploads');
        const isUploads = tab === 'uploads';
        if (libPane) {
            libPane.hidden = isUploads;
            libPane.classList.toggle('d-flex', !isUploads);
        }
        if (upPane) {
            upPane.hidden = !isUploads;
            upPane.classList.toggle('d-flex', isUploads);
        }
        if (libTab) {
            if (!isUploads) libTab.setAttribute('aria-current', 'page');
            else libTab.removeAttribute('aria-current');
        }
        if (upTab) {
            if (isUploads) upTab.setAttribute('aria-current', 'page');
            else upTab.removeAttribute('aria-current');
        }
    };

    deleteDetails?.addEventListener('click', async () => {
        if (!selectedItem) return;
        const item = selectedItem;
        const id = item.dataset.id;
        const performDelete = async () => {
            deleteDetails.disabled = true;
            detailsStatus.textContent = 'Moving to Trash...';
            try {
                const response = await fetch(`${mediaLibraryUrl}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                    },
                });
                if (!response.ok) throw new Error('Could not delete file.');
                const idx = mediaItems.indexOf(item);
                if (idx !== -1) mediaItems.splice(idx, 1);
                if (multiSelected.has(item.dataset.path)) {
                    multiSelected.delete(item.dataset.path);
                    syncMultiUseButton();
                }
                item.remove();
                inspectImage(null);
                filterModalMedia();
            } catch (error) {
                detailsStatus.textContent = error.message;
            } finally {
                deleteDetails.disabled = false;
            }
        };

        if (typeof window.showCustomConfirm === 'function') {
            window.showCustomConfirm('Move to Trash', 'Move this file to Trash?', performDelete);
        } else if (confirm('Move this file to Trash?')) {
            await performDelete();
        }
    });

    saveDetails.addEventListener('click', async () => {
        const item = selectedItem;
        const session = pickerSession;
        if (!item) return;
        saveDetails.disabled = true;
        useImage.disabled = true;
        detailsStatus.textContent = 'Saving…';
        try {
            const endpoint = @json(route('admin.media.update', ['media' => '__id__']));
            const response = await fetch(endpoint.replace('__id__', item.dataset.id), {
                method: 'PUT',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
                body: JSON.stringify({title: detailsTitle.value, alt_text: detailsAlt.value}),
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Could not save attachment details.');
            item.dataset.mediaTitle = result.media.title;
            item.dataset.alt = result.media.alt_text ?? '';
            item.dataset.title = (result.media.title + ' ' + item.dataset.name).toLowerCase();
            item.querySelector('.media-picker-title').textContent = result.media.title;
            filterModalMedia();
            if (session === pickerSession && item === selectedItem) detailsStatus.textContent = 'Saved.';
        } catch (error) {
            if (session === pickerSession && item === selectedItem) detailsStatus.textContent = error.message;
        } finally {
            saveDetails.disabled = false;
            useImage.disabled = !selectedItem;
        }
    });
    let uploading = false;
    let pickerShown = false;
    let activeMediaInputTarget = null;
    let activeMediaPreviewTarget = null;

    function configurePicker(filesAllowed) {
        allowFiles = filesAllowed;
        document.getElementById('mediaPickerModalLabel').textContent = allowFiles ? 'Choose a file' : 'Choose an image';
        document.getElementById('mediaPickerUploadHelp').textContent = allowFiles
            ? 'Images, documents, ZIP archives, video, and audio.'
            : 'JPEG, PNG, and WebP. JPEG and PNG images are converted to WebP.';
        document.getElementById('mediaPickerUploadLimit').textContent = allowFiles ? 'Max 50 MB per file' : 'Max 5 MB per image';
        uploadFile.accept = allowFiles
            ? @json(App\Http\Controllers\Admin\MediaController::FILE_EXTENSIONS).split(',').map(extension => '.' + extension).join(',')
            : '.jpg,.jpeg,.png,.webp';
        syncTypeControls(allowFiles ? 'all' : 'images');
    }

    function openMediaPicker(inputId, previewId, { allowFiles: filesAllowed = false } = {}) {
        configurePicker(filesAllowed);
        multiMode = false;
        multiSelected.clear();
        multiOnConfirm = null;
        useImage.textContent = allowFiles ? 'Use file' : 'Use image';
        mediaItems.forEach(item => item.classList.remove('is-multi-selected'));
        activeMediaInputTarget = typeof inputId === 'string' ? document.getElementById(inputId) : inputId;
        activeMediaPreviewTarget = typeof previewId === 'string' ? document.getElementById(previewId) : (previewId || null);
        pickerSession++;
        uploadStatus.hidden = true;
        window.switchModalMediaTab('library');
        inspectImage(mediaItems.find(item => item.dataset.path === activeMediaInputTarget?.value) ?? null);
        mediaSearch.value = '';
        filterModalMedia();
        bootstrap.Modal.getOrCreateInstance(mediaPicker).show();
    }

    window.openMediaMultiPicker = function ({ selectedPaths = [], onConfirm = null } = {}) {
        configurePicker(false);
        multiMode = true;
        multiSelected.clear();
        multiOnConfirm = onConfirm;
        activeMediaInputTarget = null;
        activeMediaPreviewTarget = null;
        pickerSession++;
        uploadStatus.hidden = true;
        window.switchModalMediaTab('library');

        const preselected = new Set((selectedPaths || []).filter(Boolean));
        let firstMatched = null;
        mediaItems.forEach(item => {
            const matched = preselected.has(item.dataset.path);
            item.classList.toggle('is-multi-selected', matched);
            if (matched) {
                multiSelected.set(item.dataset.path, {
                    path: item.dataset.path,
                    url: item.dataset.url,
                    title: item.dataset.mediaTitle || item.dataset.name,
                    alt: item.dataset.alt || '',
                });
                if (!firstMatched) firstMatched = item;
            }
        });

        inspectImage(firstMatched);
        syncMultiUseButton();
        mediaSearch.value = '';
        filterModalMedia();
        bootstrap.Modal.getOrCreateInstance(mediaPicker).show();
    };

    function selectMediaForInput(path, url) {
        if (activeMediaInputTarget) {
            activeMediaInputTarget.value = path;
            activeMediaInputTarget.dispatchEvent(new Event('change', { bubbles: true }));
            activeMediaInputTarget.dispatchEvent(new Event('input', { bubbles: true }));
        }
        const field = activeMediaInputTarget?.closest('[data-cms-image-field]');
        if (field && activeMediaInputTarget.value && activeMediaInputTarget.matches('[data-image-value]')) {
            const filledEl = field.querySelector('[data-image-filled]');
            const dropEl = field.querySelector('[data-image-drop]');
            if (filledEl) filledEl.hidden = false;
            if (dropEl) dropEl.hidden = true;
        }
        if (activeMediaPreviewTarget && activeMediaInputTarget?.value) {
            activeMediaPreviewTarget.src = url;
            activeMediaPreviewTarget.hidden = false;
        }
        const hide = () => bootstrap.Modal.getInstance(mediaPicker)?.hide();
        if (pickerShown) hide();
        else mediaPicker.addEventListener('shown.bs.modal', hide, { once: true });
    }

    function syncTypeControls(activeType) {
        if (typeSelect) typeSelect.value = activeType;
        typePills.forEach(btn => {
            const active = btn.dataset.mediaType === activeType;
            btn.classList.toggle('btn-brand', active);
            btn.classList.toggle('btn-outline-secondary', !active);
        });
    }

    function filterModalMedia() {
        const query = mediaSearch.value.toLowerCase().trim();
        const activeType = typeSelect?.value || 'all';
        const activeDate = dateSelect?.value || 'all';
        let count = 0;
        mediaItems.forEach(item => {
            const matchQuery = !query || item.dataset.title.includes(query);
            const matchType = activeType === 'all' || (item.dataset.typeGroup || 'images') === activeType;
            const matchDate = activeDate === 'all' || (item.dataset.dateYm || '') === activeDate;
            item.hidden = item.disabled || !(matchQuery && matchType && matchDate);
            if (!item.hidden) count++;
        });
        document.getElementById('modalMediaCount').textContent = count + (count === 1 ? ' file' : ' files');
        document.getElementById('modalMediaEmpty').hidden = count > 0;
    }

    mediaSearch.addEventListener('input', filterModalMedia);
    searchBtn?.addEventListener('click', filterModalMedia);
    typeSelect?.addEventListener('change', () => {
        syncTypeControls(typeSelect.value);
        filterModalMedia();
    });
    dateSelect?.addEventListener('change', filterModalMedia);
    typePills.forEach(btn => {
        btn.addEventListener('click', () => {
            syncTypeControls(btn.dataset.mediaType);
            filterModalMedia();
        });
    });
    mediaPicker.addEventListener('shown.bs.modal', () => {
        pickerShown = true;
        mediaSearch.focus();
    });
    function bindMediaItem(item) {
        item.addEventListener('click', () => {
            if (multiMode) {
                toggleMultiItem(item);
            }
            inspectImage(item);
        });
        const img = item.querySelector('img');
        if (img) {
            img.addEventListener('error', () => {
                item.disabled = true;
                filterModalMedia();
            });
        }
    }

    function addUploadedImage(media) {
        const mime = media.mime_type || 'image/webp';
        const typeGroup = mime.startsWith('image/') ? 'images' : (mime.startsWith('video/') ? 'video' : (mime.startsWith('audio/') ? 'audio' : 'documents'));
        const nowYm = new Date().toISOString().slice(0, 7);
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'media-picker-item';
        item.dataset.title = ((media.title || '') + ' ' + media.original_name).toLowerCase();
        item.dataset.typeGroup = typeGroup;
        item.dataset.dateYm = nowYm;
        item.dataset.path = media.path;
        item.dataset.url = media.url;
        item.dataset.id = media.id;
        item.dataset.name = media.original_name;
        item.dataset.mediaTitle = media.title || media.original_name;
        item.dataset.alt = media.alt_text ?? '';
        const preview = document.createElement('span');
        preview.className = 'media-picker-image';
        const multiBadge = document.createElement('span');
        multiBadge.className = 'media-multi-badge';
        multiBadge.setAttribute('aria-hidden', 'true');
        multiBadge.innerHTML = '<i class="fa-solid fa-check"></i>';
        preview.append(multiBadge);
        if (typeGroup === 'images') {
            const image = document.createElement('img');
            image.alt = '';
            image.src = media.url;
            preview.append(image);
        } else {
            const icon = document.createElement('i');
            icon.className = 'fa-solid ' + (typeGroup === 'video' ? 'fa-film' : (typeGroup === 'audio' ? 'fa-music' : 'fa-file-lines')) + ' fa-2x text-muted';
            preview.append(icon);
        }
        const title = document.createElement('span');
        title.className = 'media-picker-title';
        title.textContent = media.title || media.original_name;
        item.append(preview, title);
        bindMediaItem(item);
        mediaItems.unshift(item);
        mediaGrid.prepend(item);
        filterModalMedia();
        return item;
    }

    function showUploadStatus(message, isError = false) {
        uploadStatus.textContent = message;
        uploadStatus.hidden = false;
        uploadStatus.classList.toggle('text-danger', isError);
    }

    async function uploadPickerFile(file) {
        if (!file || uploading) return;
        const session = pickerSession;
        const data = new FormData();
        data.append('file', file);
        if (!allowFiles) data.append('image_picker', '1');
        uploading = true;
        browseButton.disabled = true;
        showUploadStatus(allowFiles ? 'Uploading file...' : 'Uploading image...');

        try {
            const response = await fetch(@json(route('admin.media.store')), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: data,
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.media) {
                throw new Error(result.errors?.file?.[0] || 'Upload failed. Try again.');
            }

            const item = addUploadedImage(result.media);
            if (session === pickerSession) {
                if (multiMode && !multiSelected.has(item.dataset.path)) {
                    toggleMultiItem(item);
                }
                inspectImage(item);
                uploadStatus.hidden = true;
                window.switchModalMediaTab('library');
            }
        } catch (error) {
            if (session === pickerSession) showUploadStatus(error.message, true);
        } finally {
            uploadFile.value = '';
            browseButton.disabled = false;
            uploading = false;
        }
    }

    mediaItems.forEach(bindMediaItem);
    mediaPicker.addEventListener('hide.bs.modal', () => {
        pickerSession++;
        pickerShown = false;
    });
    browseButton.addEventListener('click', () => uploadFile.click());
    uploadFile.addEventListener('change', () => uploadPickerFile(uploadFile.files[0]));
    uploadArea.addEventListener('dragover', event => {
        event.preventDefault();
        uploadArea.classList.add('is-dragging');
    });
    uploadArea.addEventListener('dragleave', event => {
        if (!uploadArea.contains(event.relatedTarget)) uploadArea.classList.remove('is-dragging');
    });
    uploadArea.addEventListener('drop', event => {
        event.preventDefault();
        uploadArea.classList.remove('is-dragging');
        if (event.dataTransfer.files.length !== 1) {
            showUploadStatus(allowFiles ? 'Choose one file at a time.' : 'Choose one image at a time.', true);
            return;
        }
        uploadPickerFile(event.dataTransfer.files[0]);
    });

    function setCmsImageFieldValue(field, path, url) {
        const input = field?.querySelector('[data-image-value]');
        const preview = field?.querySelector('[data-image-preview]');
        if (!input) return;
        input.value = path;
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.dispatchEvent(new Event('input', { bubbles: true }));
        const filled = field.querySelector('[data-image-filled]');
        const drop = field.querySelector('[data-image-drop]');
        if (filled && drop) {
            filled.hidden = !path;
            drop.hidden = Boolean(path);
        }
        if (preview && path) {
            preview.src = url;
            preview.hidden = false;
        }
    }

    function openImageField(field) {
        const repeaterWrapper = field.closest('.acf-repeater-wrapper');
        if (repeaterWrapper && typeof window.openMediaMultiPicker === 'function' && typeof window.acfAddRepeaterRow === 'function') {
            const repeaterName = repeaterWrapper.dataset.repeater;
            const currentRow = field.closest('tr[data-row]');
            const currentCell = field.closest('td');
            const colIndex = currentRow && currentCell ? [...currentRow.children].indexOf(currentCell) : -1;
            const currentPath = field.querySelector('[data-image-value]')?.value || '';

            window.openMediaMultiPicker({
                selectedPaths: currentPath ? [currentPath] : [],
                onConfirm: (items) => {
                    if (!items || items.length === 0) return;
                    setCmsImageFieldValue(field, items[0].path, items[0].url);
                    const tbody = repeaterWrapper.querySelector('tbody');
                    for (let i = 1; i < items.length; i++) {
                        window.acfAddRepeaterRow(repeaterName);
                        const rows = tbody ? tbody.querySelectorAll('tr[data-row]') : [];
                        const newRow = rows[rows.length - 1];
                        const targetCell = (newRow && colIndex >= 0) ? newRow.children[colIndex] : newRow;
                        const targetField = targetCell?.querySelector('[data-cms-image-field]');
                        if (targetField) {
                            setCmsImageFieldValue(targetField, items[i].path, items[i].url);
                        }
                    }
                },
            });
            return;
        }
        openMediaPicker(field.querySelector('[data-image-value]'), field.querySelector('[data-image-preview]'));
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('[data-image-pick], [data-image-remove]');
        const field = button?.closest('[data-cms-image-field]');
        if (!field) return;
        if (button.matches('[data-image-pick]')) {
            openImageField(field);
            return;
        }
        const input = field.querySelector('[data-image-value]');
        if (input) input.value = '';
        const filledEl = field.querySelector('[data-image-filled]');
        if (filledEl) filledEl.hidden = true;
        field.querySelector('[data-image-preview]')?.removeAttribute('src');
        const drop = field.querySelector('[data-image-drop]');
        if (drop) {
            drop.hidden = false;
            drop.focus();
        }
        input?.dispatchEvent(new Event('change', { bubbles: true }));
        input?.dispatchEvent(new Event('input', { bubbles: true }));
    });

    document.addEventListener('dragover', event => {
        const drop = event.target.closest('[data-image-drop]');
        if (!drop || !event.dataTransfer.types.includes('Files')) return;
        event.preventDefault();
        drop.classList.add('is-dragging');
    });

    document.addEventListener('dragleave', event => {
        const drop = event.target.closest('[data-image-drop]');
        if (drop && !drop.contains(event.relatedTarget)) drop.classList.remove('is-dragging');
    });

    document.addEventListener('drop', event => {
        const drop = event.target.closest('[data-image-drop]');
        if (!drop) return;
        event.preventDefault();
        drop.classList.remove('is-dragging');
        openImageField(drop.closest('[data-cms-image-field]'));
        if (event.dataTransfer.files.length === 1) uploadPickerFile(event.dataTransfer.files[0]);
        else showUploadStatus('Choose one image at a time.', true);
    });
</script>
