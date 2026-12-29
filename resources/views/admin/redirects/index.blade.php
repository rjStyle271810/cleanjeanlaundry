@extends('layouts.admin')

@section('title', '301 Redirects')
@section('page-title', '301 Redirects')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">301 Redirects</h1>
        <p class="text-muted small mb-0">Manage permanent (301) and temporary (302) URL redirects across your website.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <form method="GET" action="{{ route('admin.redirects.index') }}" class="d-flex gap-2">
            <input type="search" name="s" value="{{ $search }}" class="form-control form-control-sm" style="width: 220px;" placeholder="Search source or target...">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Search</button>
            @if($search !== '')
                <a href="{{ route('admin.redirects.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
        @include('admin.partials.screen-options', ['screenId' => 'redirects', 'mode' => 'button'])
    </div>
</div>

@include('admin.partials.screen-options', [
    'screenId' => 'redirects',
    'mode' => 'panel',
    'columns' => ['type' => 'Type', 'status' => 'Status', 'hits' => 'Hits'],
    'showPerPage' => false,
])

{{-- Add New Redirect Card --}}
<div class="apex-card mb-4">
    <div class="apex-card-header d-flex justify-content-between align-items-center" style="cursor: pointer;" data-bs-toggle="collapse" data-bs-target="#addRedirectCollapse" aria-expanded="true">
        <h6 class="fw-bold m-0"><i class="fa-solid fa-plus me-2"></i>Add New Redirect</h6>
        <i class="fa-solid fa-chevron-down small text-muted"></i>
    </div>
    <div id="addRedirectCollapse" class="collapse show">
        <form method="POST" action="{{ route('admin.redirects.store') }}" class="apex-card-body p-4">
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Request / Source Path</label>
                    <div class="redirect-combobox position-relative">
                        <div class="input-group">
                            <input type="text" name="source_path" id="add_source_path" value="{{ old('source_path') }}"
                                   class="form-control redirect-combo-input" placeholder="/about or search site pages..." autocomplete="off" required>
                            <button type="button" class="btn btn-outline-secondary redirect-combo-toggle" tabindex="-1" aria-label="Show site pages">
                                <i class="fa-solid fa-chevron-down small"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Destination / Target URL</label>
                    <div class="redirect-combobox position-relative">
                        <div class="input-group">
                            <input type="text" name="target_url" id="add_target_url" value="{{ old('target_url') }}"
                                   class="form-control redirect-combo-input" placeholder="/contact, https://... or search site pages..." autocomplete="off" required>
                            <button type="button" class="btn btn-outline-secondary redirect-combo-toggle" tabindex="-1" aria-label="Show site pages">
                                <i class="fa-solid fa-chevron-down small"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small fw-bold">Redirect Type</label>
                    <select name="status_code" class="form-select">
                        <option value="301" @selected(old('status_code', '301') == '301')>301 &mdash; Permanent Redirect</option>
                        <option value="302" @selected(old('status_code') == '302')>302 &mdash; Temporary Redirect</option>
                    </select>
                </div>
                <div class="col-md-3 pb-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="add_is_active" name="is_active" value="1" @checked(old('is_active', true))>
                        <label class="form-check-label fw-semibold" for="add_is_active">Active</label>
                    </div>
                </div>
                <div class="col-md-4 text-md-end">
                    <button type="submit" class="btn btn-brand px-4">
                        <i class="fa-solid fa-right-left me-1"></i> Add Redirect
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Redirects Table --}}
<div class="apex-card">
    <div class="apex-table-container">
        <table class="table apex-table align-middle mb-0" data-screen-table="redirects">
            <thead>
                <tr>
                    <th style="width: 36px;"></th>
                    <th>Source Path</th>
                    <th>Target URL</th>
                    <th data-screen-col="type" style="width: 90px;">Type</th>
                    <th data-screen-col="status" style="width: 110px;">Status</th>
                    <th data-screen-col="hits" style="width: 80px;">Hits</th>
                    <th class="text-end" style="width: 210px;">Actions</th>
                </tr>
            </thead>
            <tbody id="redirectsTableBody">
                @forelse($redirects as $redir)
                    {{-- View Row --}}
                    <tr class="redirect-view-row" data-id="{{ $redir->id }}" draggable="true">
                        <td class="text-muted drag-handle" style="cursor: grab;" title="Drag to reorder">
                            <i class="fa-solid fa-grip-vertical"></i>
                        </td>
                        <td>
                            <code class="text-dark bg-light px-2 py-1 rounded">{{ $redir->source_path }}</code>
                        </td>
                        <td>
                            <code class="text-secondary">{{ $redir->target_url }}</code>
                        </td>
                        <td data-screen-col="type">
                            <span class="badge bg-light text-dark border">{{ $redir->status_code }}</span>
                        </td>
                        <td data-screen-col="status">
                            <form method="POST" action="{{ route('admin.redirects.toggle', $redir) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <button type="submit" class="badge border {{ $redir->is_active ? 'bg-success-subtle text-success border-success-subtle' : 'bg-light text-muted' }}" style="cursor: pointer;">
                                    {{ $redir->is_active ? 'Active' : 'Inactive' }}
                                </button>
                            </form>
                        </td>
                        <td data-screen-col="hits" class="small fw-semibold">{{ number_format($redir->hits) }}</td>
                        <td class="text-end align-middle">
                            <div class="d-inline-flex align-items-center justify-content-end gap-3 small">
                                <a href="{{ url($redir->source_path) }}" target="_blank" rel="noopener"
                                   class="btn btn-link btn-sm p-0 border-0 text-decoration-none text-secondary d-inline-flex align-items-center gap-1" style="line-height: 1;">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i><span>Test</span>
                                </a>
                                <button type="button"
                                        class="btn btn-link btn-sm p-0 border-0 text-decoration-none text-secondary d-inline-flex align-items-center gap-1 btn-edit-redirect"
                                        style="line-height: 1;" data-id="{{ $redir->id }}">
                                    <i class="fa-solid fa-pen"></i><span>Edit</span>
                                </button>
                                <form method="POST" action="{{ route('admin.redirects.destroy', $redir) }}" class="d-inline-flex align-items-center m-0"
                                      onsubmit="event.preventDefault(); showCustomConfirm('Delete Redirect', 'Delete redirect {{ addslashes($redir->source_path) }}?', () => this.submit());">
                                    @csrf @method('DELETE')
                                    <button type="submit"
                                            class="btn btn-link btn-sm p-0 border-0 text-decoration-none text-danger d-inline-flex align-items-center gap-1"
                                            style="line-height: 1;">
                                        <i class="fa-solid fa-trash"></i><span>Delete</span>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    {{-- Inline Edit Row --}}
                    <tr class="redirect-edit-row d-none bg-light-subtle" data-edit-id="{{ $redir->id }}">
                        <td colspan="7" class="p-3">
                            <form method="POST" action="{{ route('admin.redirects.update', $redir) }}">
                                @csrf @method('PUT')
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Source path</label>
                                        <div class="redirect-combobox position-relative">
                                            <div class="input-group input-group-sm">
                                                <input type="text" name="source_path" value="{{ $redir->source_path }}" class="form-control redirect-combo-input" autocomplete="off" required>
                                                <button type="button" class="btn btn-outline-secondary redirect-combo-toggle" tabindex="-1" aria-label="Show site pages">
                                                    <i class="fa-solid fa-chevron-down small"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label small fw-bold mb-1">Target URL</label>
                                        <div class="redirect-combobox position-relative">
                                            <div class="input-group input-group-sm">
                                                <input type="text" name="target_url" value="{{ $redir->target_url }}" class="form-control redirect-combo-input" autocomplete="off" required>
                                                <button type="button" class="btn btn-outline-secondary redirect-combo-toggle" tabindex="-1" aria-label="Show site pages">
                                                    <i class="fa-solid fa-chevron-down small"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-2">
                                        <label class="form-label small fw-bold mb-1">Type</label>
                                        <div class="d-flex align-items-center gap-2">
                                            <select name="status_code" class="form-select form-select-sm">
                                                <option value="301" @selected($redir->status_code == 301)>301</option>
                                                <option value="302" @selected($redir->status_code == 302)>302</option>
                                            </select>
                                            <div class="form-check m-0">
                                                <input class="form-check-input" type="checkbox" id="edit_active_{{ $redir->id }}" name="is_active" value="1" @checked($redir->is_active)>
                                                <label class="form-check-label small" for="edit_active_{{ $redir->id }}">Active</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-2 d-flex align-items-center justify-content-end gap-2">
                                        <button type="submit" class="btn btn-sm btn-brand">
                                            <i class="fa-solid fa-check me-1"></i>Save
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary btn-cancel-edit" data-id="{{ $redir->id }}">
                                            Cancel
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">No redirects configured yet. Add your first 301/302 redirect above.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Shared Floating Combobox Menu --}}
<div id="redirectComboMenu" class="shadow-lg border rounded-3 bg-white p-2 d-none" style="position: fixed; z-index: 1080; overflow-y: auto;">
    @foreach($siteLinks as $groupLabel => $links)
        <div class="combo-group">
            <div class="px-2 py-1 small fw-bold text-muted text-uppercase">{{ $groupLabel }}</div>
            @foreach($links as $lnk)
                <button type="button" class="dropdown-item rounded-2 py-1.5 px-2 combo-option" data-path="{{ $lnk['path'] }}">
                    <div class="fw-semibold small">{{ $lnk['title'] }}</div>
                    <div class="text-muted" style="font-size: 0.75rem;">{{ $lnk['path'] }}</div>
                </button>
            @endforeach
        </div>
    @endforeach
    <div class="combo-empty small text-muted px-2 py-2 {{ empty($siteLinks) ? '' : 'd-none' }}">
        No published pages found &mdash; type any custom path or URL.
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const comboMenu = document.getElementById('redirectComboMenu');
    const comboOptions = Array.from(comboMenu.querySelectorAll('.combo-option'));
    const comboGroups = Array.from(comboMenu.querySelectorAll('.combo-group'));
    const comboEmpty = comboMenu.querySelector('.combo-empty');
    let activeComboInput = null;
    let activeComboAnchor = null;

    function positionComboMenu(anchor) {
        const rect = anchor.getBoundingClientRect();
        const spaceBelow = window.innerHeight - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const maxH = Math.min(280, Math.max(150, Math.max(spaceBelow, spaceAbove)));
        comboMenu.style.width = `${rect.width}px`;
        comboMenu.style.maxWidth = `${rect.width}px`;
        comboMenu.style.left = `${rect.left}px`;
        comboMenu.style.maxHeight = `${maxH}px`;
        if (spaceBelow >= 170 || spaceBelow >= spaceAbove) {
            comboMenu.style.top = `${rect.bottom + 4}px`;
            comboMenu.style.bottom = 'auto';
        } else {
            comboMenu.style.top = 'auto';
            comboMenu.style.bottom = `${window.innerHeight - rect.top + 4}px`;
        }
    }

    function filterComboMenu(query) {
        const q = (query || '').trim().toLowerCase();
        let anyVisible = false;
        comboOptions.forEach(opt => {
            const match = q === '' || opt.textContent.toLowerCase().includes(q);
            opt.classList.toggle('d-none', !match);
            if (match) anyVisible = true;
        });
        comboGroups.forEach(grp => {
            const hasVisible = grp.querySelectorAll('.combo-option:not(.d-none)').length > 0;
            grp.classList.toggle('d-none', !hasVisible);
        });
        comboEmpty?.classList.toggle('d-none', anyVisible);
    }

    function openComboFor(input, anchor, filterText = '') {
        activeComboInput = input;
        activeComboAnchor = anchor;
        filterComboMenu(filterText);
        comboMenu.classList.remove('d-none');
        positionComboMenu(anchor);
    }

    function closeComboMenu() {
        comboMenu.classList.add('d-none');
        activeComboInput = null;
        activeComboAnchor = null;
    }

    document.querySelectorAll('.redirect-combobox').forEach(box => {
        const input = box.querySelector('.redirect-combo-input');
        const toggleBtn = box.querySelector('.redirect-combo-toggle');
        const anchor = box.querySelector('.input-group');

        input.addEventListener('focus', () => openComboFor(input, anchor, input.value));
        input.addEventListener('click', (e) => {
            e.stopPropagation();
            openComboFor(input, anchor, input.value);
        });
        input.addEventListener('input', () => openComboFor(input, anchor, input.value));

        toggleBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (!comboMenu.classList.contains('d-none') && activeComboInput === input) {
                closeComboMenu();
            } else {
                openComboFor(input, anchor, '');
                input.focus();
            }
        });
    });

    comboOptions.forEach(opt => {
        opt.addEventListener('mousedown', (e) => {
            e.preventDefault();
            if (activeComboInput) {
                activeComboInput.value = opt.dataset.path;
            }
            closeComboMenu();
        });
    });

    comboMenu.addEventListener('click', (e) => e.stopPropagation());
    document.addEventListener('click', closeComboMenu);
    window.addEventListener('resize', () => {
        if (activeComboAnchor && !comboMenu.classList.contains('d-none')) {
            positionComboMenu(activeComboAnchor);
        }
    });
    window.addEventListener('scroll', (e) => {
        if (!comboMenu.classList.contains('d-none') && !comboMenu.contains(e.target)) {
            closeComboMenu();
        }
    }, true);

    // Inline Edit Toggle
    document.querySelectorAll('.btn-edit-redirect').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            document.querySelector(`.redirect-view-row[data-id="${id}"]`)?.classList.add('d-none');
            document.querySelector(`.redirect-edit-row[data-edit-id="${id}"]`)?.classList.remove('d-none');
        });
    });
    document.querySelectorAll('.btn-cancel-edit').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            document.querySelector(`.redirect-edit-row[data-edit-id="${id}"]`)?.classList.add('d-none');
            document.querySelector(`.redirect-view-row[data-id="${id}"]`)?.classList.remove('d-none');
        });
    });

    // Drag & Drop Row Reordering
    const tbody = document.getElementById('redirectsTableBody');
    let draggedRow = null;

    tbody?.querySelectorAll('.redirect-view-row').forEach(row => {
        row.addEventListener('dragstart', () => {
            draggedRow = row;
            row.classList.add('opacity-50');
        });
        row.addEventListener('dragend', () => {
            row.classList.remove('opacity-50');
            draggedRow = null;
            const order = Array.from(tbody.querySelectorAll('.redirect-view-row')).map(r => r.dataset.id);
            fetch(@json(route('admin.redirects.reorder')), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({ order }),
            });
        });
        row.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!draggedRow || draggedRow === row) return;
            const rect = row.getBoundingClientRect();
            const after = (e.clientY - rect.top) > (rect.height / 2);
            const editRow = tbody.querySelector(`.redirect-edit-row[data-edit-id="${draggedRow.dataset.id}"]`);
            if (after) {
                const targetEdit = tbody.querySelector(`.redirect-edit-row[data-edit-id="${row.dataset.id}"]`) || row;
                targetEdit.after(draggedRow);
            } else {
                row.before(draggedRow);
            }
            if (editRow) draggedRow.after(editRow);
        });
    });
});
</script>
@endpush
@endsection
