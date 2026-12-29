@extends('layouts.admin')

@section('title', 'All Users & Roles')
@section('page-title', 'Users & Roles')

@section('content')
<div class="apex-card">
    <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="fw-bold m-0">All Users &amp; Access Management</h6>
            <small class="text-muted">Manage staff profiles, roles, appearance, and module permissions in one place</small>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name or email..." style="width: 190px;">
                <select name="role" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                    <option value="">All Roles</option>
                    @foreach(['superadmin' => 'Superadmin', 'admin' => 'Admin', 'editor' => 'Editor'] as $rk => $rl)
                        <option value="{{ $rk }}" @selected(request('role') === $rk)>{{ $rl }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                @if(request()->filled('search') || request()->filled('role'))
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-link text-decoration-none">Clear</a>
                @endif
            </form>
            @include('admin.partials.screen-options', ['screenId' => 'users', 'mode' => 'button'])
            <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-brand px-3">
                + Add New User
            </a>
        </div>
    </div>
    @include('admin.partials.screen-options', [
        'screenId' => 'users',
        'mode' => 'panel',
        'columns' => ['email' => 'Email Address', 'role' => 'Assigned Role', 'access' => 'Module Access', 'status' => 'Account Status', 'active' => 'Last Active'],
    ])
    <div class="apex-table-wrapper">
        <form method="POST" action="{{ route('admin.users.bulk-action') }}" id="usersBulkForm">
            @csrf
            <div class="px-3 py-2 border-bottom bg-light-subtle d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <select name="action" id="usersBulkActionSelect" class="form-select form-select-sm" style="width: 190px;">
                        <option value="">Bulk Actions</option>
                        <option value="active">Activate Selected</option>
                        <option value="inactive">Suspend / Inactive</option>
                        <option value="delete">Delete Selected</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary" id="usersBulkApplyBtn">Apply</button>
                </div>
                <small class="text-muted" id="usersSelectedCount">0 selected</small>
            </div>
        <table class="table apex-table cms-post-table align-middle mb-0" data-screen-table="users">
            <thead>
                <tr>
                    <th style="width: 36px;" class="ps-3">
                        <input type="checkbox" class="form-check-input" id="usersSelectAll" aria-label="Select all users">
                    </th>
                    <th>Name</th>
                    <th data-screen-col="email">Email Address</th>
                    <th data-screen-col="role">Assigned Role</th>
                    <th data-screen-col="access">Module Access</th>
                    <th data-screen-col="status">Account Status</th>
                    <th data-screen-col="active">Last Active</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                    @php
                        $avatarColor = match ($user->role) {
                            'superadmin' => '#ff3f6c',
                            'admin' => '#2563eb',
                            'editor' => '#0d9488',
                            'author' => '#7c3aed',
                            default => '#64748b',
                        };
                        $totalCount = count($modules);
                        $accessibleCount = $user->isSuperAdmin()
                            ? $totalCount
                            : collect($modules)->filter(fn ($label, $key) => $user->canAccessModule($key))->count();
                    @endphp
                    @php
                        $canBulkModify = !$user->isSuperAdmin() && $user->id !== auth()->id();
                    @endphp
                    <tr>
                        <td class="ps-3">
                            <input type="checkbox" class="form-check-input user-row-checkbox" name="ids[]" value="{{ $user->id }}" @disabled(!$canBulkModify) aria-label="Select {{ $user->display_name ?? $user->name }}">
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold text-white flex-shrink-0"
                                      style="width: 38px; height: 38px; background: {{ $avatarColor }}; font-size: 0.85rem;">
                                    {{ $user->initials }}
                                </span>
                                <div>
                                    <div class="fw-semibold d-flex align-items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="text-decoration-none text-dark">{{ $user->display_name ?? $user->name }}</a>
                                        @if($user->id === auth()->id())
                                            <span class="badge bg-primary-subtle text-primary" style="font-size: 0.68rem;">You</span>
                                        @endif
                                    </div>
                                    <div class="cms-row-actions small mt-1 d-flex flex-wrap align-items-center gap-2">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="text-decoration-none">Edit</a>
                                        @if(!$user->isSuperAdmin() && $user->id !== auth()->id())
                                            <span class="text-muted">|</span>
                                            <form method="POST" action="{{ route('admin.modules.duplicate', $user) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-link p-0 text-decoration-none small">Duplicate</button>
                                            </form>
                                            <span class="text-muted">|</span>
                                            <form method="POST" action="{{ route('admin.modules.destroy', $user) }}" class="d-inline"
                                                  onsubmit="event.preventDefault(); showCustomConfirm('Delete User', 'Delete user {{ addslashes($user->display_name ?? $user->name) }}? This action cannot be undone.', () => this.submit());">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td data-screen-col="email" class="small text-muted">{{ $user->email }}</td>
                        <td data-screen-col="role">
                            <span class="badge bg-secondary-subtle text-secondary text-uppercase fw-bold">
                                {{ $user->role }}
                            </span>
                        </td>
                        <td data-screen-col="access">
                            @if($user->isSuperAdmin())
                                <span class="badge bg-light text-dark border fw-semibold">Full Access</span>
                            @else
                                <span class="badge bg-light text-dark border fw-semibold">{{ $accessibleCount }} / {{ $totalCount }} modules</span>
                            @endif
                        </td>
                        <td data-screen-col="status">
                            <span class="status-pill {{ $user->status === 'active' ? 'published' : 'draft' }}">
                                {{ ucfirst($user->status) }}
                            </span>
                        </td>
                        <td data-screen-col="active">
                            <small class="text-muted">{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Never' }}</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        </form>
        @if($users->hasPages())
            <div class="p-3 border-top">
                {{ $users->links('vendor.pagination.admin') }}
            </div>
        @endif
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectAll = document.getElementById('usersSelectAll');
    const rowCbs = Array.from(document.querySelectorAll('.user-row-checkbox:not(:disabled)'));
    const countEl = document.getElementById('usersSelectedCount');
    const bulkForm = document.getElementById('usersBulkForm');
    const bulkAction = document.getElementById('usersBulkActionSelect');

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

