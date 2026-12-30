@extends('layouts.admin')

@section('title', 'Manage ' . $postType->plural_label)
@section('page-title', $postType->plural_label)

@section('content')
@php
    $module = 'cpt_' . $postType->post_type_key;
    $isTrashView = ($status ?? 'all') === 'trash';
    $hasThumbnailCol = $postType->supportsFeature('featured_image') || $postType->supportsFeature('banner_image');
    $perPage = $entries->perPage();
@endphp

<!-- rjStyle Style Filter Tabs -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('admin.cpt.index', [$postType->post_type_key, 'status' => 'all']) }}"
           class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.cpt.index', [$postType->post_type_key, 'status' => 'published']) }}"
           class="btn btn-sm {{ ($status ?? '') === 'published' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            Published <span class="badge bg-white text-dark ms-1">{{ $counts['published'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.cpt.index', [$postType->post_type_key, 'status' => 'scheduled']) }}"
           class="btn btn-sm {{ ($status ?? '') === 'scheduled' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            Scheduled @if(($counts['scheduled'] ?? 0) > 0)<span class="badge bg-white text-dark ms-1">{{ $counts['scheduled'] }}</span>@endif
        </a>
        <a href="{{ route('admin.cpt.index', [$postType->post_type_key, 'status' => 'draft']) }}"
           class="btn btn-sm {{ ($status ?? '') === 'draft' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            Drafts <span class="badge bg-white text-dark ms-1">{{ $counts['draft'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.cpt.index', [$postType->post_type_key, 'status' => 'trash']) }}"
           class="btn btn-sm {{ ($status ?? '') === 'trash' ? 'btn-danger text-white' : 'btn-light border text-danger' }}">
            Trash <span class="badge {{ ($status ?? '') === 'trash' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }} ms-1">{{ $counts['trash'] ?? 0 }}</span>
        </a>
    </div>

    @if($isTrashView && ($counts['trash'] ?? 0) > 0)
        <form method="POST" action="{{ route('admin.cpt.empty-trash', $postType->post_type_key) }}" onsubmit="event.preventDefault(); showCustomConfirm('Empty Trash', 'Permanently delete all {{ strtolower($postType->plural_label) }} in trash? This cannot be undone.', () => this.submit());">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-danger">Empty Trash</button>
        </form>
    @endif
</div>

<div class="apex-card">
    <div class="apex-card-header d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold m-0">{{ $isTrashView ? 'Trashed ' . $postType->plural_label : $postType->plural_label }}</h6>
            <small class="text-muted">
                @if($isTrashView)
                    Items in trash can be restored or permanently removed from database
                @else
                    {{ $postType->description ?: 'Manage ' . strtolower($postType->plural_label) . ' content & custom fields' }}
                @endif
            </small>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.cpt.create', $postType->post_type_key) }}" class="btn btn-sm btn-brand px-3">
                + Add New {{ $postType->singular_label }}
            </a>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-bottom bg-light-subtle">
        <div class="d-flex align-items-center gap-2">
            <select class="form-select form-select-sm cms-bulk-select" data-module="{{ $module }}" style="width: 170px;">
                <option value="">Bulk actions</option>
                @if($isTrashView)
                    <option value="restore">Restore</option>
                    <option value="force_delete">Delete Permanently</option>
                @else
                    <option value="publish">Set to Published</option>
                    <option value="draft">Move to Draft</option>
                    <option value="trash">Move to Trash</option>
                @endif
            </select>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cptApplyBulkAction('{{ $module }}', this)">Apply</button>
        </div>
        <div class="d-flex align-items-center gap-2">
            <input type="search" class="form-control form-control-sm" placeholder="Filter {{ strtolower($postType->plural_label) }}..." oninput="cptFilterRows(this, '{{ $module }}')" style="width: 210px;">
            <button type="button" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" data-bs-toggle="collapse" data-bs-target="#cmsScreenOptions_{{ $module }}" aria-expanded="false">
                <i class="fa-solid fa-sliders"></i> Screen Options <i class="fa-solid fa-chevron-down screen-options-caret" style="font-size: 0.7rem;"></i>
            </button>
        </div>
    </div>

    <div class="collapse screen-options-collapse border-bottom bg-white" id="cmsScreenOptions_{{ $module }}">
        <div class="px-3 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="small fw-bold text-uppercase text-muted mb-2">Columns</div>
                <div class="d-flex flex-wrap gap-3">
                    @if($hasThumbnailCol)
                        <label class="d-inline-flex align-items-center gap-1 small"><input type="checkbox" class="form-check-input mt-0 cms-col-toggle" data-module="{{ $module }}" data-col="thumbnail" checked> Thumbnail</label>
                    @endif
                    <label class="d-inline-flex align-items-center gap-1 small"><input type="checkbox" class="form-check-input mt-0 cms-col-toggle" data-module="{{ $module }}" data-col="author" checked> Author</label>
                    <label class="d-inline-flex align-items-center gap-1 small"><input type="checkbox" class="form-check-input mt-0 cms-col-toggle" data-module="{{ $module }}" data-col="date" checked> Date</label>
                </div>
            </div>
            <form method="GET" action="{{ url()->current() }}" class="d-flex align-items-end gap-2">
                @foreach(request()->except(['per_page', 'page']) as $qKey => $qVal)
                    @if(is_scalar($qVal))<input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">@endif
                @endforeach
                <div>
                    <label class="small fw-bold text-uppercase text-muted d-block mb-1" for="perPage_{{ $module }}">Items per page</label>
                    <input type="number" min="5" max="100" id="perPage_{{ $module }}" name="per_page" class="form-control form-control-sm" value="{{ $perPage ?? 20 }}" style="width: 90px;">
                </div>
                <button type="submit" class="btn btn-sm btn-brand">Apply</button>
            </form>
        </div>
    </div>

    <form id="cmsBulkForm_{{ $module }}" method="POST" action="{{ route('admin.cpt.bulk-action', $postType->post_type_key) }}" class="d-none">
        @csrf
        <input type="hidden" name="bulk_action" id="cmsBulkActionInput_{{ $module }}">
        <div id="cmsBulkIds_{{ $module }}"></div>
    </form>

    <div class="apex-table-container">
        <table class="table apex-table cms-post-table" id="cmsPostTable_{{ $module }}">
            <thead>
                <tr>
                    <th style="width: 36px;" class="ps-3">
                        <input type="checkbox" class="form-check-input" onchange="cptToggleSelectAll(this, '{{ $module }}')" aria-label="Select all">
                    </th>
                    @if($hasThumbnailCol)<th scope="col" data-cms-col="thumbnail" class="cms-col-compact">Thumbnail</th>@endif
                    <th scope="col" class="cms-col-title">
                        <a href="{{ \App\Support\ModuleOrdering::sortUrl(request(), 'title') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                            Title <i class="{{ \App\Support\ModuleOrdering::sortIconClass(request(), 'title') }}"></i>
                        </a>
                    </th>
                    <th scope="col" data-cms-col="author" class="cms-col-compact">Author</th>
                    <th scope="col" data-cms-col="date" class="cms-col-compact">
                        <a href="{{ \App\Support\ModuleOrdering::sortUrl(request(), 'date') }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1">
                            Date <i class="{{ \App\Support\ModuleOrdering::sortIconClass(request(), 'date') }}"></i>
                        </a>
                    </th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    @php
                        $publicUrl = (!$entry->trashed() && $postType->publicly_queryable && $entry->status === 'published' && !$entry->isScheduled())
                            ? \App\Support\ContentPermalink::customPostUrl($postType, $entry)
                            : null;
                    @endphp
                    <tr class="cms-post-row" data-row-id="{{ $entry->id }}">
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input cms-row-check-{{ $module }}" value="{{ $entry->id }}" aria-label="Select {{ $entry->title }}">
                        </td>
                        @if($hasThumbnailCol)
                            @php $thumb = $entry->image ?? $entry->banner_image ?? null; @endphp
                            <td data-cms-col="thumbnail" class="cms-col-compact">
                                @if(filled($thumb))
                                    <img src="{{ asset($thumb) }}" alt="" class="rounded border" style="width: 42px; height: 42px; object-fit: cover;">
                                @else
                                    <span class="d-inline-flex align-items-center justify-content-center rounded border bg-light text-muted" style="width: 42px; height: 42px;" aria-hidden="true">
                                        <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                    </span>
                                @endif
                            </td>
                        @endif
                        <td class="cms-col-title">
                            @if($entry->trashed())
                                <strong>{{ $entry->title }}</strong>
                            @else
                                <a class="fw-semibold cms-list-title" href="{{ route('admin.cpt.edit', [$postType->post_type_key, $entry->id]) }}">{{ $entry->title }}</a>
                            @endif
                            <div class="cms-row-actions d-flex flex-wrap align-items-center gap-2 mt-1">
                                @if($entry->trashed())
                                    <form method="POST" action="{{ route('admin.cpt.restore', [$postType->post_type_key, $entry->id]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-link p-0">Restore</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.cpt.force-delete', [$postType->post_type_key, $entry->id]) }}"
                                          onsubmit="event.preventDefault(); showCustomConfirm('Delete permanently?', 'This item will be permanently removed.', () => this.submit());">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger p-0">Delete permanently</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.cpt.edit', [$postType->post_type_key, $entry->id]) }}">Edit</a>
                                    <button type="button" class="btn btn-link p-0" data-bs-toggle="collapse"
                                            data-bs-target="#quick-edit-{{ $entry->id }}" aria-expanded="false" aria-controls="quick-edit-{{ $entry->id }}">Quick Edit</button>
                                    <form method="POST" action="{{ route('admin.cpt.destroy', [$postType->post_type_key, $entry->id]) }}"
                                          onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash?', 'You can restore this item later.', () => this.submit());">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-link text-danger p-0">Trash</button>
                                    </form>
                                    @if($publicUrl)<a href="{{ $publicUrl }}" target="_blank" rel="noopener">View</a>@endif
                                @endif
                            </div>
                            @unless($entry->trashed())
                                <div class="collapse mt-2" id="quick-edit-{{ $entry->id }}">
                                    <form method="POST" action="{{ route('admin.cpt.quick-edit', [$postType->post_type_key, $entry->id]) }}" class="d-flex flex-wrap align-items-end gap-2">
                                        @csrf @method('PATCH')
                                        <label>Title <input class="form-control form-control-sm" name="title" value="{{ $entry->title }}" maxlength="255" required></label>
                                        <label>Permalink slug <input class="form-control form-control-sm" name="slug" value="{{ $entry->slug }}" maxlength="191" required></label>
                                        <label>Status
                                            <select name="status" class="form-select form-select-sm">
                                                @foreach(['published', 'draft'] as $value)
                                                    <option @selected($entry->status === $value) value="{{ $value }}">{{ ucfirst($value) }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                        <button class="btn btn-sm btn-brand" type="submit">Update</button>
                                    </form>
                                </div>
                            @endunless
                        </td>
                        <td data-cms-col="author" class="cms-col-compact">{{ $entry->author?->display_name ?? 'Not recorded' }}</td>
                        <td data-cms-col="date" class="cms-col-compact">
                            <span class="status-pill {{ $entry->trashed() ? 'closed' : ($entry->isScheduled() ? 'draft' : $entry->status) }}">{{ $entry->trashed() ? 'Trashed' : ($entry->isScheduled() ? 'Scheduled' : ucfirst($entry->status)) }}</span>
                            <small class="d-block mt-1 text-muted">{{ ($entry->published_at ?? $entry->created_at)?->format('M j, Y g:i A') ?? 'Date unavailable' }}</small>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ 4 + ($hasThumbnailCol ? 1 : 0) }}">No items in this view.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-3 border-top bg-light-subtle">
        <div class="d-flex align-items-center gap-2">
            <select class="form-select form-select-sm cms-bulk-select" data-module="{{ $module }}" style="width: 170px;" aria-label="Bottom bulk actions">
                <option value="">Bulk actions</option>
                @if($isTrashView)
                    <option value="restore">Restore</option>
                    <option value="force_delete">Delete Permanently</option>
                @else
                    <option value="publish">Set to Published</option>
                    <option value="draft">Move to Draft</option>
                    <option value="trash">Move to Trash</option>
                @endif
            </select>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="cptApplyBulkAction('{{ $module }}', this)">Apply</button>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="small text-muted">
                @if($entries->total() > 0)
                    Showing {{ $entries->firstItem() }}–{{ $entries->lastItem() }} of {{ $entries->total() }} items
                @else
                    0 items
                @endif
            </div>
            @if($entries->hasPages())
                <div>{{ $entries->onEachSide(1)->links('vendor.pagination.admin') }}</div>
            @endif
        </div>
    </div>
</div>

<script>
function cptToggleSelectAll(master, module) {
    document.querySelectorAll('.cms-row-check-' + module).forEach(cb => {
        const row = cb.closest('tr');
        if (!row || row.style.display !== 'none') cb.checked = master.checked;
    });
}

function cptApplyBulkAction(module, btn) {
    const select = (btn && btn.parentElement?.querySelector('.cms-bulk-select'))
        || document.querySelector('.cms-bulk-select[data-module="' + module + '"]');
    const action = select ? select.value : '';
    const checked = Array.from(document.querySelectorAll('.cms-row-check-' + module + ':checked')).map(cb => cb.value);
    if (!action || checked.length === 0) return;

    const doSubmit = () => {
        document.getElementById('cmsBulkActionInput_' + module).value = action;
        const container = document.getElementById('cmsBulkIds_' + module);
        container.innerHTML = '';
        checked.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = id;
            container.appendChild(input);
        });
        document.getElementById('cmsBulkForm_' + module).submit();
    };

    if (action === 'force_delete') {
        showCustomConfirm('Delete permanently?', 'The selected ' + checked.length + ' item(s) will be permanently removed.', doSubmit);
    } else {
        doSubmit();
    }
}

function cptFilterRows(input, module) {
    const term = (input.value || '').toLowerCase().trim();
    document.querySelectorAll('#cmsPostTable_' + module + ' tbody tr.cms-post-row').forEach(row => {
        const text = row.innerText.toLowerCase();
        row.style.display = !term || text.includes(term) ? '' : 'none';
    });
}

document.querySelectorAll('.cms-col-toggle[data-module="{{ $module }}"]').forEach(cb => {
    const key = 'cms_col_{{ $module }}_' + cb.dataset.col;
    const saved = localStorage.getItem(key);
    if (saved === '0') {
        cb.checked = false;
        document.querySelectorAll('#cmsPostTable_{{ $module }} [data-cms-col="' + cb.dataset.col + '"]').forEach(el => el.style.display = 'none');
    }
    cb.addEventListener('change', () => {
        localStorage.setItem(key, cb.checked ? '1' : '0');
        document.querySelectorAll('#cmsPostTable_{{ $module }} [data-cms-col="' + cb.dataset.col + '"]').forEach(el => el.style.display = cb.checked ? '' : 'none');
    });
});
</script>
@endsection
