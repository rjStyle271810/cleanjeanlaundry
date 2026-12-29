@extends('layouts.admin')

@section('title', 'Module Management')
@section('page-title', 'Module Management')

@section('content')
<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h6 class="fw-bold m-0"><i class="fa-solid fa-shield-halved me-2"></i>Module Management (Superadmin Only)</h6>
            <small class="text-muted">Manage user accounts and click Edit to configure module access permissions.</small>
        </div>
        <form method="GET" action="{{ route('admin.modules.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <select name="role" class="form-select form-select-sm" style="width: auto; min-width: 130px;">
                <option value="">All Roles</option>
                @foreach(['admin' => 'Admin', 'editor' => 'Editor', 'author' => 'Author'] as $rKey => $rLabel)
                    <option value="{{ $rKey }}" @selected(request('role') === $rKey)>{{ $rLabel }}</option>
                @endforeach
            </select>
            <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name or email..." style="width: 220px;">
            <button type="submit" class="btn btn-sm btn-brand">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Filter
            </button>
            @if(request()->filled('search') || request()->filled('role'))
                <a href="{{ route('admin.modules.index') }}" class="btn btn-sm btn-outline-secondary">
                    <i class="fa-solid fa-xmark me-1"></i> Reset
                </a>
            @endif
            @include('admin.partials.screen-options', ['screenId' => 'modules', 'mode' => 'button'])
        </form>
    </div>

    @include('admin.partials.screen-options', [
        'screenId' => 'modules',
        'mode' => 'panel',
        'columns' => ['role' => 'Role', 'status' => 'Status', 'access' => 'Module Access'],
        'showPerPage' => true,
        'perPage' => $users->perPage(),
    ])

    <div class="apex-table-container">
        <form method="POST" action="{{ route('admin.users.bulk-action') }}" id="modulesBulkForm">
            @csrf
            <div class="px-3 py-2 border-bottom bg-light-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <select name="action" id="modulesBulkActionSelect" class="form-select form-select-sm" style="width: 190px;">
                        <option value="">Bulk Actions</option>
                        <option value="active">Activate Selected</option>
                        <option value="inactive">Suspend / Inactive</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Apply</button>
                </div>
                <small class="text-muted" id="modulesSelectedCount">0 selected</small>
            </div>
        <table class="table apex-table cms-post-table align-middle mb-0" data-screen-table="modules">
            <thead>
                <tr>
                    <th style="width: 36px;" class="ps-3">
                        <input type="checkbox" class="form-check-input" id="modulesSelectAll" aria-label="Select all users">
                    </th>
                    <th class="cms-col-title">User</th>
                    <th data-screen-col="role" class="cms-col-compact text-nowrap">Role</th>
                    <th data-screen-col="status" class="cms-col-compact text-nowrap">Status</th>
                    <th data-screen-col="access" class="cms-col-compact text-nowrap">Module Access</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    @php
                        $accessible = collect($modules)->filter(fn ($label, $key) => $u->canAccessModule($key));
                        $totalCount = count($modules);
                        $avatarColor = match ($u->role) {
                            'superadmin' => '#ff3f6c',
                            'admin' => '#2563eb',
                            'editor' => '#0d9488',
                            'author' => '#7c3aed',
                            default => '#64748b',
                        };
                    @endphp
                    <tr>
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input mod-row-checkbox" name="ids[]" value="{{ $u->id }}" aria-label="Select {{ $u->display_name ?? $u->name }}">
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold text-white flex-shrink-0"
                                      style="width: 38px; height: 38px; background: {{ $avatarColor }}; font-size: 0.85rem;">
                                    {{ $u->initials }}
                                </span>
                                <div>
                                    <div class="fw-semibold">
                                        <a href="{{ route('admin.modules.edit', $u) }}" class="text-decoration-none text-dark">{{ $u->display_name ?? $u->name }}</a>
                                    </div>
                                    <div class="small text-muted">{{ $u->email }}</div>
                                    <div class="cms-row-actions small mt-1 d-flex flex-wrap gap-2">
                                        <a href="{{ route('admin.modules.edit', $u) }}" class="text-decoration-none cms-action-edit">Edit</a>
                                        <span class="text-muted">|</span>
                                        <form method="POST" action="{{ route('admin.modules.duplicate', $u) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-link p-0 text-decoration-none small cms-action-duplicate">Duplicate</button>
                                        </form>
                                        <span class="text-muted">|</span>
                                        <form method="POST" action="{{ route('admin.modules.destroy', $u) }}" class="d-inline"
                                              onsubmit="event.preventDefault(); showCustomConfirm('Delete User', 'Delete user {{ addslashes($u->display_name ?? $u->name) }}? This action cannot be undone.', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small cms-action-delete">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td data-screen-col="role" class="cms-col-compact text-nowrap">
                            <span class="badge bg-light text-dark border text-uppercase">{{ $u->role }}</span>
                        </td>
                        <td data-screen-col="status" class="cms-col-compact text-nowrap">
                            @if($u->status === 'active')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                            @endif
                        </td>
                        <td data-screen-col="access" class="cms-col-compact text-nowrap">
                            <div class="d-flex flex-nowrap align-items-center gap-1">
                                <span class="badge bg-light text-dark border fw-semibold me-1">
                                    {{ $accessible->count() }} / {{ $totalCount }} modules
                                </span>
                                @foreach($accessible->take(3) as $modLabel)
                                    <span class="badge bg-light text-muted border fw-normal">{{ $modLabel }}</span>
                                @endforeach
                                @if($accessible->count() > 3)
                                    <span class="small text-muted">+{{ $accessible->count() - 3 }} more</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            <i class="fa-solid fa-users-slash fa-lg mb-2 d-block"></i>
                            No users found matching your criteria.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </form>
    </div>

    @if($users->hasPages() || $users->total() > 0)
        <div class="px-4 py-3 border-top">
            {{ $users->links('vendor.pagination.admin') }}
        </div>
    @endif
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('modulesSelectAll');
    const rowCbs = Array.from(document.querySelectorAll('.mod-row-checkbox'));
    const countEl = document.getElementById('modulesSelectedCount');
    const bulkForm = document.getElementById('modulesBulkForm');
    const bulkAction = document.getElementById('modulesBulkActionSelect');

    function syncSelectedCount() {
        const checked = rowCbs.filter(cb => cb.checked).length;
        if (countEl) countEl.textContent = checked + ' selected';
        if (selectAll) {
            selectAll.checked = rowCbs.length > 0 && checked === rowCbs.length;
            selectAll.indeterminate = checked > 0 && checked < rowCbs.length;
        }
    }

    selectAll?.addEventListener('change', function () {
        rowCbs.forEach(cb => { cb.checked = this.checked; });
        syncSelectedCount();
    });
    rowCbs.forEach(cb => cb.addEventListener('change', syncSelectedCount));

    bulkForm?.addEventListener('submit', function (e) {
        const act = bulkAction?.value || '';
        const checked = rowCbs.filter(cb => cb.checked).length;
        if (!act || checked === 0) {
            e.preventDefault();
            if (typeof window.showAdminToast === 'function') {
                window.showAdminToast('Please select at least one user and a bulk action.', 'warning');
            }
            return;
        }
        if (act === 'delete') {
            e.preventDefault();
            showCustomConfirm('Delete Selected Users', `Delete ${checked} selected user(s)? This action cannot be undone.`, () => bulkForm.submit());
        }
    });
});
</script>
@endsection
