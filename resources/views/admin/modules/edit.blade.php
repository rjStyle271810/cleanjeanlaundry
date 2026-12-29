@extends('layouts.admin')

@section('title', 'Edit User & Module Access')
@section('page-title', 'Edit User & Module Access')

@php
    $moduleMeta = [
        'dashboard'    => ['icon' => 'fa-gauge-high',     'desc' => 'Overview widgets, stats & recent leads'],
        'media'        => ['icon' => 'fa-photo-film',     'desc' => 'Upload, organize & manage media assets'],
        'pages'        => ['icon' => 'fa-file-lines',     'desc' => 'Edit website pages (Editors cannot create)'],
        'banners'      => ['icon' => 'fa-images',         'desc' => 'Homepage hero banners & slides'],
        'blog'         => ['icon' => 'fa-newspaper',      'desc' => 'Blog articles (Authors: own posts only)'],
        'testimonials' => ['icon' => 'fa-quote-left',     'desc' => 'Client testimonials & reviews'],
        'services'     => ['icon' => 'fa-briefcase',      'desc' => 'Service listings & categories'],
        'menus'        => ['icon' => 'fa-bars',           'desc' => 'Header & footer navigation menus'],
        'faqs'         => ['icon' => 'fa-circle-question','desc' => 'Frequently asked questions'],
        'inquiries'    => ['icon' => 'fa-envelope-open-text', 'desc' => 'Contact form submissions & leads'],
        'settings'     => ['icon' => 'fa-sliders',        'desc' => 'General, SEO & Function global settings'],
        'smtp'         => ['icon' => 'fa-paper-plane',    'desc' => 'Outgoing mail server configuration'],
    ];
@endphp

@section('content')
<div class="mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('admin.modules.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Module Management
    </a>
    <form method="POST" action="{{ route('admin.modules.destroy', $user) }}"
          onsubmit="return confirm('Delete user {{ addslashes($user->display_name ?? $user->name) }}? This action cannot be undone.');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-outline-danger">
            <i class="fa-solid fa-trash me-1"></i> Delete User
        </button>
    </form>
</div>

<form method="POST" action="{{ route('admin.modules.update', $user) }}" id="editUserModulesForm">
    @csrf
    @method('PUT')

    {{-- Top Section: User Profile Management --}}
    <div class="apex-card mb-4">
        <div class="apex-card-header d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold text-white flex-shrink-0"
                  style="width: 48px; height: 48px; background: var(--scheme-primary, #ff3f6c); font-size: 1rem;">
                {{ $user->initials }}
            </span>
            <div>
                <h6 class="fw-bold m-0">{{ $user->display_name ?? $user->name }}</h6>
                <small class="text-muted">Update user profile details, role assignment, and account status</small>
            </div>
        </div>
        <div class="p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="user_name" class="form-label fw-semibold small text-uppercase text-muted">Full Name <span class="text-danger">*</span></label>
                    <input type="text" id="user_name" name="name" value="{{ old('name', $user->name) }}"
                           class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="user_email" class="form-label fw-semibold small text-uppercase text-muted">Email Address <span class="text-danger">*</span></label>
                    <input type="email" id="user_email" name="email" value="{{ old('email', $user->email) }}"
                           class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="user_role" class="form-label fw-semibold small text-uppercase text-muted">Role <span class="text-danger">*</span></label>
                    <select id="user_role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                        @foreach(['admin' => 'Admin', 'editor' => 'Editor (Cannot create pages)', 'author' => 'Author (Own blog posts only)', 'subscriber' => 'Subscriber (No admin access)'] as $rKey => $rLabel)
                            <option value="{{ $rKey }}" @selected(old('role', $user->role) === $rKey)>{{ $rLabel }}</option>
                        @endforeach
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="user_status" class="form-label fw-semibold small text-uppercase text-muted">Account Status <span class="text-danger">*</span></label>
                    <select id="user_status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                        <option value="active" @selected(old('status', $user->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Section: Module-Wise Granular Permissions --}}
    <div class="apex-card mb-4">
        <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="fw-bold m-0"><i class="fa-solid fa-cubes me-2"></i>Module Access Permissions</h6>
                <small class="text-muted">Configure Read, Write, Publish &amp; Delete permissions per module group. Users with Delete permission can also permanently delete. ACF &amp; Module Management remain Superadmin-only.</small>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="modSelectAll">
                    <i class="fa-solid fa-check-double me-1"></i> Select All
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="modDeselectAll">
                    <i class="fa-solid fa-ban me-1"></i> Clear All
                </button>
            </div>
        </div>

        <div class="p-4 d-flex flex-column gap-4" id="modulePermissionsGrid">
            @php
                $allActions = [
                    'read' => 'Read',
                    'write' => 'Write',
                    'publish' => 'Publish',
                    'delete' => 'Delete',
                    'duplicate' => 'Duplicate',
                ];
            @endphp

            @foreach($permissionGroups as $groupKey => $group)
                <div class="border rounded-3 overflow-hidden bg-white shadow-sm">
                    <div class="px-4 py-3 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2"
                                  style="width: 30px; height: 30px; background: rgba(255, 63, 108, 0.08); color: var(--brand-ink, #ff3f6c);">
                                <i class="fa-solid {{ $group['icon'] }}"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold m-0 small text-uppercase">{{ $group['title'] }}</h6>
                                <small class="text-muted">{{ $group['desc'] }}</small>
                            </div>
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 small group-toggle-btn" data-group="{{ $groupKey }}">
                            Toggle Group
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4" style="min-width: 240px;">Module &amp; Submenus</th>
                                    @foreach($allActions as $actKey => $actLabel)
                                        <th class="text-center small text-uppercase text-muted fw-semibold" style="width: 115px;">{{ $actLabel }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $childCounts = collect($group['modules'])->filter(fn ($m) => !empty($m['parent']))->countBy('parent');
                                @endphp
                                @foreach($group['modules'] as $modKey => $modCfg)
                                    @php
                                        $disabledForRole = $user->role === 'author' && !in_array($modKey, ['dashboard', 'blog'], true);
                                        $isSubmodule = !empty($modCfg['parent']);
                                        $parentKey = $modCfg['parent'] ?? null;
                                        $subCount = $childCounts[$modKey] ?? 0;
                                    @endphp
                                    <tr data-module-card="{{ $modKey }}"
                                        data-group="{{ $groupKey }}"
                                        @if($parentKey) data-parent-module="{{ $parentKey }}" @endif
                                        class="{{ $disabledForRole ? 'opacity-50 bg-light' : '' }} {{ $isSubmodule ? 'submodule-row' : 'parent-module-row' }}"
                                        style="{{ $isSubmodule ? 'background-color: #fafbfc;' : '' }}">
                                        <td class="{{ $isSubmodule ? 'ps-5' : 'ps-4' }}" style="{{ $isSubmodule ? 'border-left: 3px solid rgba(255, 63, 108, 0.35);' : '' }}">
                                            <div class="d-flex align-items-center justify-content-between gap-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <input type="checkbox" class="form-check-input row-master-toggle" style="cursor: pointer;" title="Toggle all actions for {{ $modCfg['label'] }}" @disabled($disabledForRole)>
                                                    @if($isSubmodule)
                                                        <span class="text-muted small">&#8627;</span>
                                                        <span class="small fw-medium text-secondary">{{ $modCfg['label'] }}</span>
                                                    @else
                                                        <span class="fw-semibold text-dark">{{ $modCfg['label'] }}</span>
                                                        @if($subCount > 0)
                                                            <span class="badge rounded-pill fw-normal" style="background: rgba(255, 63, 108, 0.1); color: #ff3f6c; font-size: 0.7rem;">
                                                                {{ $subCount }} {{ Str::plural('submenu', $subCount) }}
                                                            </span>
                                                        @endif
                                                    @endif
                                                </div>
                                                @if(!$isSubmodule && $subCount > 0)
                                                    <button type="button"
                                                            class="btn btn-sm btn-link text-muted p-0 px-1 text-decoration-none toggle-submodules-btn"
                                                            data-target-parent="{{ $modKey }}"
                                                            title="Show/hide submenus"
                                                            aria-expanded="true">
                                                        <i class="fa-solid fa-chevron-down small"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                        @foreach($allActions as $actKey => $actLabel)
                                            <td class="text-center">
                                                @if(in_array($actKey, $modCfg['actions'], true))
                                                    <input class="form-check-input module-perm-checkbox"
                                                           type="checkbox"
                                                           name="permissions[{{ $modKey }}][{{ $actKey }}]"
                                                           value="1"
                                                           data-mod="{{ $modKey }}"
                                                           data-action="{{ $actKey }}"
                                                           data-group="{{ $groupKey }}"
                                                           @checked($user->canPerform($modKey, $actKey))
                                                           @disabled($disabledForRole)>
                                                @else
                                                    <span class="text-muted">&mdash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="pt-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <a href="{{ route('admin.modules.index') }}" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-arrow-left me-1"></i> Cancel
                </a>
                <button type="submit" class="btn btn-brand px-4">
                    <i class="fa-solid fa-check me-1"></i> Save User &amp; Permissions
                </button>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.getElementById('user_role');
    const checkboxes = document.querySelectorAll('.module-perm-checkbox');
    const selectAllBtn = document.getElementById('modSelectAll');
    const deselectAllBtn = document.getElementById('modDeselectAll');

    function syncRowMaster(row) {
        const master = row.querySelector('.row-master-toggle');
        const cbs = Array.from(row.querySelectorAll('.module-perm-checkbox'));
        if (!master || !cbs.length) return;
        const checkedCount = cbs.filter(cb => cb.checked).length;
        master.checked = checkedCount === cbs.length;
        master.indeterminate = checkedCount > 0 && checkedCount < cbs.length;
    }

    document.querySelectorAll('[data-module-card]').forEach(syncRowMaster);

    document.querySelectorAll('.toggle-submodules-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const parentKey = this.getAttribute('data-target-parent');
            const expanded = this.getAttribute('aria-expanded') === 'true';
            const nextState = !expanded;
            this.setAttribute('aria-expanded', nextState ? 'true' : 'false');
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = nextState ? 'fa-solid fa-chevron-down small' : 'fa-solid fa-chevron-right small';
            }
            document.querySelectorAll(`tr[data-parent-module="${parentKey}"]`).forEach(subRow => {
                subRow.classList.toggle('d-none', !nextState);
            });
        });
    });

    function syncRoleConstraints() {
        const isAuthor = roleSelect && roleSelect.value === 'author';
        document.querySelectorAll('[data-module-card]').forEach(row => {
            const modKey = row.getAttribute('data-module-card');
            const allowedForAuthor = modKey === 'dashboard' || modKey === 'blog';
            const rowCbs = row.querySelectorAll('.module-perm-checkbox, .row-master-toggle');
            if (isAuthor && !allowedForAuthor) {
                rowCbs.forEach(cb => { cb.checked = false; cb.disabled = true; });
                row.classList.add('bg-light', 'opacity-50');
            } else {
                rowCbs.forEach(cb => { cb.disabled = false; });
                row.classList.remove('bg-light', 'opacity-50');
            }
            syncRowMaster(row);
        });
    }

    document.querySelectorAll('.row-master-toggle').forEach(master => {
        master.addEventListener('change', function () {
            const row = this.closest('tr');
            row.querySelectorAll('.module-perm-checkbox').forEach(cb => {
                if (!cb.disabled) cb.checked = this.checked;
            });
        });
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            syncRowMaster(this.closest('tr'));
        });
    });

    document.querySelectorAll('.group-toggle-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const grp = this.getAttribute('data-group');
            const grpCbs = Array.from(document.querySelectorAll(`.module-perm-checkbox[data-group="${grp}"]`)).filter(cb => !cb.disabled);
            const allChecked = grpCbs.length > 0 && grpCbs.every(cb => cb.checked);
            grpCbs.forEach(cb => { cb.checked = !allChecked; });
            document.querySelectorAll(`tr[data-group="${grp}"]`).forEach(syncRowMaster);
        });
    });

    roleSelect?.addEventListener('change', syncRoleConstraints);
    selectAllBtn?.addEventListener('click', () => {
        checkboxes.forEach(cb => { if (!cb.disabled) cb.checked = true; });
        document.querySelectorAll('[data-module-card]').forEach(syncRowMaster);
    });
    deselectAllBtn?.addEventListener('click', () => {
        checkboxes.forEach(cb => { if (!cb.disabled) cb.checked = false; });
        document.querySelectorAll('[data-module-card]').forEach(syncRowMaster);
    });

    document.querySelectorAll('[data-module-card]').forEach(syncRowMaster);
});
</script>
@endpush
@endsection
