@extends('layouts.admin')

@section('title', 'Edit User: ' . $user->name)
@section('page-title', 'User Profile & Role Management')

@section('content')
@php
    $requestedTab = request()->query('tab', 'account');
    if ($errors->has('new_password')) {
        $activeTab = 'security';
    } elseif ($errors->has('theme') || $errors->has('display_mode') || $errors->hasAny(['colors.body', 'colors.surface', 'colors.button', 'colors.text'])) {
        $activeTab = 'appearance';
    } elseif ($requestedTab === 'modules' && !empty($canManageModules)) {
        $activeTab = 'modules';
    } elseif (in_array($requestedTab, ['account', 'security', 'appearance'], true)) {
        $activeTab = $requestedTab;
    } else {
        $activeTab = 'account';
    }
@endphp
<nav class="profile-breadcrumb mb-2" aria-label="Breadcrumb">
    <a href="{{ route('admin.dashboard') }}">Dashboard</a>
    <span aria-hidden="true" class="mx-2">/</span>
    <a href="{{ route('admin.users.index') }}">Users</a>
    <span aria-hidden="true" class="mx-2">/</span>
    <span aria-current="page">{{ $user->display_name ?? $user->name }}</span>
</nav>

<div class="profile-hero-banner apex-card rounded-3 mb-4 p-4 position-relative">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div class="d-flex align-items-center gap-3">
            @include('admin.partials.hero-avatar-picker', ['user' => $user, 'formId' => 'userAccountForm'])
            <div>
                <span class="small text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.1em;">Team Member</span>
                <h4 class="fw-bold m-0">{{ $user->display_name ?? $user->name }}</h4>
                <div class="d-flex align-items-center gap-2 mt-1">
                    <span class="small text-muted">{{ $user->job_title ?? 'Website Team Member' }}</span>
                    <span class="badge bg-secondary-subtle text-body text-uppercase px-2 py-1 fw-bold" style="font-size: 0.65rem;">{{ $user->role }}</span>
                    <span class="status-pill {{ $user->status === 'active' ? 'published' : 'closed' }}" style="font-size: 0.7rem;">
                        {{ ucfirst($user->status) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="text-md-end text-muted small">
            <div>{{ $user->email }}</div>
            <div class="mt-1">Joined {{ $user->created_at?->format('M d, Y') }}</div>
            @if($user->last_login_at)
                <div class="mt-1">Last login: {{ $user->last_login_at->diffForHumans() }}</div>
            @endif
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-3" data-sticky-sidebar>
        <div class="apex-card mb-4">
            <div class="apex-card-body p-2">
                <div class="nav flex-column nav-pills" id="userEditTabs" role="tablist" aria-orientation="vertical">
                    <button class="nav-link {{ $activeTab === 'account' ? 'active' : '' }} text-start py-2 px-3 d-flex align-items-center gap-2"
                            id="user-account-tab-btn" data-bs-toggle="pill" data-bs-target="#user-tab-account"
                            type="button" role="tab" aria-controls="user-tab-account" aria-selected="{{ $activeTab === 'account' ? 'true' : 'false' }}">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        <div>
                            <div class="fw-bold small">Account</div>
                            <small class="text-muted" style="font-size: 0.7rem;">Profile, role &amp; status</small>
                        </div>
                    </button>
                    <button class="nav-link {{ $activeTab === 'security' ? 'active' : '' }} text-start py-2 px-3 d-flex align-items-center gap-2"
                            id="user-security-tab-btn" data-bs-toggle="pill" data-bs-target="#user-tab-security"
                            type="button" role="tab" aria-controls="user-tab-security" aria-selected="{{ $activeTab === 'security' ? 'true' : 'false' }}">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        <div>
                            <div class="fw-bold small">Security</div>
                            <small class="text-muted" style="font-size: 0.7rem;">Reset user password</small>
                        </div>
                    </button>
                    <button class="nav-link {{ $activeTab === 'appearance' ? 'active' : '' }} text-start py-2 px-3 d-flex align-items-center gap-2"
                            id="user-appearance-tab-btn" data-bs-toggle="pill" data-bs-target="#user-tab-appearance"
                            type="button" role="tab" aria-controls="user-tab-appearance" aria-selected="{{ $activeTab === 'appearance' ? 'true' : 'false' }}">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4 5 5 0 015-5c1.1 0 2.1.4 3 1.1A5.99 5.99 0 0117 12a6 6 0 016 6v3H7z"></path></svg>
                        <div>
                            <div class="fw-bold small">Appearance</div>
                            <small class="text-muted" style="font-size: 0.7rem;">Theme &amp; dark mode</small>
                        </div>
                    </button>
                    @if(!empty($canManageModules))
                        <button class="nav-link {{ $activeTab === 'modules' ? 'active' : '' }} text-start py-2 px-3 d-flex align-items-center gap-2"
                                id="user-modules-tab-btn" data-bs-toggle="pill" data-bs-target="#user-tab-modules"
                                type="button" role="tab" aria-controls="user-tab-modules" aria-selected="{{ $activeTab === 'modules' ? 'true' : 'false' }}">
                            <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            <div>
                                <div class="fw-bold small">Module Management</div>
                                <small class="text-muted" style="font-size: 0.7rem;">Subadmin permissions</small>
                            </div>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-9">
        <div class="tab-content">
            {{-- TAB 1 & 2: ACCOUNT & SECURITY --}}
            <div class="tab-pane fade {{ $activeTab === 'account' ? 'show active' : '' }}" id="user-tab-account" role="tabpanel" aria-labelledby="user-account-tab-btn">
                <form method="POST" action="{{ route('admin.users.update', $user) }}" id="userAccountForm">
                    @csrf
                    @method('PUT')
                    <div class="apex-card mb-4">
                        <div class="apex-card-header">
                            <div>
                                <h6 class="fw-bold m-0">Personal Information &amp; Role</h6>
                                <small class="text-muted">Update staff profile details, assigned role, and account status</small>
                            </div>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light border"><i class="fa-solid fa-arrow-left me-1"></i> Back to Users</a>
                        </div>
                        <div class="apex-card-body p-4">
                            @php
                                $nameParts = explode(' ', trim((string) ($user->display_name ?? $user->name)), 2);
                                $initFirst = old('first_name', $user->first_name ?: ($nameParts[0] ?? ''));
                                $initLast = old('last_name', $user->last_name ?: ($nameParts[1] ?? ''));
                            @endphp
                            <div class="row g-3 mb-4 pb-3 border-bottom">
                                <div class="col-md-4">
                                    <label for="first_name" class="form-label small fw-bold text-uppercase text-secondary">First Name *</label>
                                    <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ $initFirst }}" required>
                                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="last_name" class="form-label small fw-bold text-uppercase text-secondary">Last Name *</label>
                                    <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ $initLast }}" required>
                                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-4">
                                    <label for="username" class="form-label small fw-bold text-uppercase text-secondary">Username *</label>
                                    <input type="text" class="form-control font-monospace @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username', $user->username) }}" oninput="this.value=this.value.replace(/\s+/g,'')" required>
                                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <small class="text-muted" style="font-size: 0.72rem;">No spaces allowed.</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="display_name" class="form-label small fw-bold text-uppercase text-secondary">Display Name</label>
                                    <input type="text" class="form-control" id="display_name" name="display_name" value="{{ old('display_name', $user->display_name ?? $user->name) }}">
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label small fw-bold text-uppercase text-secondary">Email Address *</label>
                                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            <div class="row g-4 mb-4 pb-3 border-bottom">
                                <div class="col-md-6">
                                    <label for="role" class="form-label small fw-bold text-uppercase text-secondary">Assigned Role</label>
                                    @if($user->id === auth()->id() && $user->isSuperAdmin())
                                        <input type="hidden" name="role" value="superadmin">
                                        <select class="form-select bg-body-tertiary" disabled>
                                            <option value="superadmin" selected>Superadmin (Full Access)</option>
                                        </select>
                                        <small class="text-muted" style="font-size: 0.72rem;">You cannot demote your own active Superadmin account.</small>
                                    @else
                                        <select name="role" id="role" class="form-select">
                                            <option value="superadmin" {{ old('role', $user->role) === 'superadmin' ? 'selected' : '' }}>Superadmin (Full Access)</option>
                                            <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Administrator</option>
                                            <option value="editor" {{ old('role', $user->role) === 'editor' ? 'selected' : '' }}>Editor</option>
                                        </select>
                                    @endif
                                </div>
                                <div class="col-md-6">
                                    <label for="status" class="form-label small fw-bold text-uppercase text-secondary">Account Status</label>
                                    <select name="status" id="status" class="form-select">
                                        <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ old('status', $user->status) === 'inactive' ? 'selected' : '' }}>Inactive / Suspended</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label for="phone" class="form-label small fw-bold text-uppercase text-secondary">Contact Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="e.g. 0402 933 561">
                                </div>
                                <div class="col-md-6">
                                    <label for="job_title" class="form-label small fw-bold text-uppercase text-secondary">Job Title / Designation</label>
                                    <input type="text" class="form-control" id="job_title" name="job_title" value="{{ old('job_title', $user->job_title) }}" placeholder="e.g. Lead Administrator">
                                </div>
                                <div class="col-md-6">
                                    <label for="website" class="form-label small fw-bold text-uppercase text-secondary">Website</label>
                                    <input type="url" class="form-control" id="website" name="website" value="{{ old('website', $user->website) }}" placeholder="https://...">
                                </div>
                                <div class="col-md-6">
                                    <label for="country" class="form-label small fw-bold text-uppercase text-secondary">Country</label>
                                    <input type="text" class="form-control" id="country" name="country" value="{{ old('country', $user->country ?? 'Australia') }}">
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label small fw-bold text-uppercase text-secondary">Address / Office Location</label>
                                    <textarea class="form-control" id="address" name="address" rows="2">{{ old('address', $user->address) }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label for="bio" class="form-label small fw-bold text-uppercase text-secondary">Staff Notes / Bio</label>
                                    <textarea class="form-control" id="bio" name="bio" rows="4">{{ old('bio', $user->bio) }}</textarea>
                                </div>
                            </div>

                            <div class="d-flex gap-2 pt-3 border-top">
                                <button type="submit" class="btn btn-brand px-4">Save User</button>
                                <a href="{{ route('admin.users.index') }}" class="btn btn-light border px-4">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="tab-pane fade {{ $activeTab === 'security' ? 'show active' : '' }}" id="user-tab-security" role="tabpanel" aria-labelledby="user-security-tab-btn">
                <form method="POST" action="{{ route('admin.users.update', $user) }}">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="name" value="{{ $user->name }}">
                    <input type="hidden" name="email" value="{{ $user->email }}">
                    <input type="hidden" name="role" value="{{ $user->role }}">
                    <input type="hidden" name="status" value="{{ $user->status }}">
                    <div class="apex-card mb-4">
                        <div class="apex-card-header">
                            <div>
                                <h6 class="fw-bold m-0">Reset Password</h6>
                                <small class="text-muted">Set a new password for this user (leave blank to keep current password)</small>
                            </div>
                        </div>
                        <div class="apex-card-body p-4">
                            <div class="row g-4 mb-4">
                                <div class="col-md-6">
                                    <label for="new_password" class="form-label small fw-bold text-uppercase text-secondary">New Password</label>
                                    <input type="password" class="form-control @error('new_password') is-invalid @enderror" id="new_password" name="new_password" autocomplete="new-password">
                                    @error('new_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="new_password_confirmation" class="form-label small fw-bold text-uppercase text-secondary">Confirm New Password</label>
                                    <input type="password" class="form-control" id="new_password_confirmation" name="new_password_confirmation" autocomplete="new-password">
                                </div>
                            </div>
                            <div class="d-flex gap-2 pt-3 border-top">
                                <button type="submit" class="btn btn-brand px-4">Update Password</button>
                                <a href="{{ route('admin.users.index') }}" class="btn btn-light border px-4">Cancel</a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            {{-- TAB 3: APPEARANCE --}}
            <div class="tab-pane fade {{ $activeTab === 'appearance' ? 'show active' : '' }}" id="user-tab-appearance" role="tabpanel" aria-labelledby="user-appearance-tab-btn">
                @include('admin.profile.appearance', [
                    'appearanceAction' => route('admin.users.update', $user),
                    'appearanceMethod' => 'PUT',
                ])
            </div>

            {{-- TAB 4: MODULE MANAGEMENT (Superadmin only, never for current user) --}}
            @if(!empty($canManageModules))
                <div class="tab-pane fade {{ $activeTab === 'modules' ? 'show active' : '' }}" id="user-tab-modules" role="tabpanel" aria-labelledby="user-modules-tab-btn">
                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="save_modules_only" value="1">
                        <div class="apex-card mb-4">
                            <div class="apex-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div>
                                    <h6 class="fw-bold m-0"><i class="fa-solid fa-shield-halved me-2 text-brand"></i>Module Access Permissions</h6>
                                    <small class="text-muted">Toggle access per module and submenu using the action pills below.</small>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <input type="search" id="modPermSearch" class="form-control form-control-sm" placeholder="Filter modules..." style="width: 170px;">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="modSelectAll"><i class="fa-solid fa-check-double me-1"></i> Select All</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="modDeselectAll"><i class="fa-solid fa-ban me-1"></i> Clear All</button>
                                </div>
                            </div>

                            <div class="p-4 d-flex flex-column gap-4">
                                @php
                                    $actionMeta = [
                                        'read' => ['label' => 'Read', 'icon' => 'fa-eye'],
                                        'write' => ['label' => 'Write', 'icon' => 'fa-pen'],
                                        'publish' => ['label' => 'Publish', 'icon' => 'fa-paper-plane'],
                                        'delete' => ['label' => 'Delete', 'icon' => 'fa-trash-can'],
                                        'duplicate' => ['label' => 'Duplicate', 'icon' => 'fa-copy'],
                                    ];
                                @endphp

                                @foreach($permissionGroups as $groupKey => $group)
                                    @php
                                        $childMap = [];
                                        $topModules = [];
                                        foreach ($group['modules'] as $mk => $mc) {
                                            if (!empty($mc['parent'])) {
                                                $childMap[$mc['parent']][$mk] = $mc;
                                            } else {
                                                $topModules[$mk] = $mc;
                                            }
                                        }
                                    @endphp
                                    <div class="perm-group-card border rounded-3 overflow-hidden">
                                        <div class="perm-group-header px-4 py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                                            <div class="d-flex align-items-center gap-3">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                                      style="width: 36px; height: 36px; background: rgba(255, 63, 108, 0.12); color: var(--brand-ink, #ff3f6c);">
                                                    <i class="fa-solid {{ $group['icon'] }}"></i>
                                                </span>
                                                <div>
                                                    <h6 class="fw-bold m-0">{{ $group['title'] }}</h6>
                                                    <small class="text-muted">{{ $group['desc'] }}</small>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-secondary group-toggle-btn" data-group="{{ $groupKey }}">
                                                Toggle Group
                                            </button>
                                        </div>

                                        <div class="p-3 d-flex flex-column gap-2">
                                            @foreach($topModules as $modKey => $modCfg)
                                                @php
                                                    $disabledForRole = $user->role === 'author' && !in_array($modKey, ['dashboard', 'blog'], true);
                                                    $subList = $childMap[$modKey] ?? [];
                                                @endphp
                                                <div class="perm-module-block border rounded-3 p-3 {{ $disabledForRole ? 'opacity-50' : '' }}"
                                                     data-module-card="{{ $modKey }}"
                                                     data-group="{{ $groupKey }}"
                                                     data-mod-label="{{ strtolower($modCfg['label']) }}">
                                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <input type="checkbox" class="form-check-input row-master-toggle m-0" style="cursor: pointer;"
                                                                   title="Toggle all actions for {{ $modCfg['label'] }}" @disabled($disabledForRole)>
                                                            <span class="fw-semibold">{{ $modCfg['label'] }}</span>
                                                            @if(count($subList) > 0)
                                                                <button type="button"
                                                                        class="btn btn-xs btn-light border rounded-pill px-2 py-0 small toggle-submodules-btn"
                                                                        data-target-parent="{{ $modKey }}"
                                                                        aria-expanded="true"
                                                                        style="font-size: 0.72rem;">
                                                                    {{ count($subList) }} {{ Str::plural('submenu', count($subList)) }}
                                                                    <i class="fa-solid fa-chevron-down ms-1"></i>
                                                                </button>
                                                            @endif
                                                        </div>

                                                        <div class="d-flex flex-wrap gap-2">
                                                            @foreach($modCfg['actions'] as $actKey)
                                                                @php $meta = $actionMeta[$actKey] ?? ['label' => ucfirst($actKey), 'icon' => 'fa-check']; @endphp
                                                                <label class="perm-pill {{ $disabledForRole ? 'disabled' : '' }}">
                                                                    <input class="module-perm-checkbox visually-hidden"
                                                                           type="checkbox"
                                                                           name="permissions[{{ $modKey }}][{{ $actKey }}]"
                                                                           value="1"
                                                                           data-mod="{{ $modKey }}"
                                                                           data-action="{{ $actKey }}"
                                                                           data-group="{{ $groupKey }}"
                                                                           @checked($user->canPerform($modKey, $actKey))
                                                                           @disabled($disabledForRole)>
                                                                    <i class="fa-solid {{ $meta['icon'] }} perm-pill-icon"></i>
                                                                    <span>{{ $meta['label'] }}</span>
                                                                </label>
                                                            @endforeach
                                                        </div>
                                                    </div>

                                                    @if(count($subList) > 0)
                                                        <div class="perm-submodules mt-3 pt-2 ps-3 ms-2 d-flex flex-column gap-2" data-parent-module="{{ $modKey }}">
                                                            @foreach($subList as $subKey => $subCfg)
                                                                @php $subDisabled = $user->role === 'author'; @endphp
                                                                <div class="perm-submodule-row rounded-2 px-3 py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 {{ $subDisabled ? 'opacity-50' : '' }}"
                                                                     data-module-card="{{ $subKey }}"
                                                                     data-group="{{ $groupKey }}"
                                                                     data-mod-label="{{ strtolower($subCfg['label']) }}">
                                                                    <div class="d-flex align-items-center gap-2">
                                                                        <input type="checkbox" class="form-check-input row-master-toggle m-0" style="cursor: pointer;"
                                                                               title="Toggle all actions for {{ $subCfg['label'] }}" @disabled($subDisabled)>
                                                                        <span class="small fw-medium">{{ $subCfg['label'] }}</span>
                                                                    </div>
                                                                    <div class="d-flex flex-wrap gap-1">
                                                                        @foreach($subCfg['actions'] as $actKey)
                                                                            @php $meta = $actionMeta[$actKey] ?? ['label' => ucfirst($actKey), 'icon' => 'fa-check']; @endphp
                                                                            <label class="perm-pill perm-pill-sm {{ $subDisabled ? 'disabled' : '' }}">
                                                                                <input class="module-perm-checkbox visually-hidden"
                                                                                       type="checkbox"
                                                                                       name="permissions[{{ $subKey }}][{{ $actKey }}]"
                                                                                       value="1"
                                                                                       data-mod="{{ $subKey }}"
                                                                                       data-action="{{ $actKey }}"
                                                                                       data-group="{{ $groupKey }}"
                                                                                       @checked($user->canPerform($subKey, $actKey))
                                                                                       @disabled($subDisabled)>
                                                                                <i class="fa-solid {{ $meta['icon'] }} perm-pill-icon"></i>
                                                                                <span>{{ $meta['label'] }}</span>
                                                                            </label>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach

                                <div class="d-flex justify-content-end pt-2">
                                    <button type="submit" class="btn btn-brand px-4"><i class="fa-solid fa-check me-1"></i> Save Module Permissions</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <style>
                    .perm-group-card {
                        background: var(--apex-card-bg, #ffffff);
                        border-color: var(--apex-card-border, #e2e8f0) !important;
                    }
                    .perm-group-header {
                        background: color-mix(in srgb, var(--apex-bg, #f8fafc) 65%, var(--apex-card-bg, #ffffff));
                    }
                    .perm-module-block {
                        background: var(--apex-card-bg, #ffffff);
                        border-color: var(--apex-card-border, #e2e8f0) !important;
                    }
                    .perm-submodules {
                        border-left: 2px solid color-mix(in srgb, var(--brand-ink, #ff3f6c) 35%, transparent);
                    }
                    .perm-submodule-row {
                        background: color-mix(in srgb, var(--apex-bg, #f8fafc) 60%, var(--apex-card-bg, #ffffff));
                    }
                    .perm-pill {
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                        padding: 5px 11px;
                        border-radius: 999px;
                        font-size: 0.78rem;
                        font-weight: 500;
                        border: 1px solid var(--apex-card-border, #cbd5e1);
                        background: var(--apex-card-bg, #ffffff);
                        color: var(--apex-text-muted, #64748b);
                        cursor: pointer;
                        user-select: none;
                        transition: all 0.15s ease;
                    }
                    .perm-pill-sm {
                        padding: 3px 9px;
                        font-size: 0.74rem;
                    }
                    .perm-pill:hover:not(.disabled) {
                        border-color: var(--brand-ink, #ff3f6c);
                        color: var(--apex-text-main, #0f172a);
                    }
                    .perm-pill:has(.module-perm-checkbox:checked) {
                        background: color-mix(in srgb, var(--brand-ink, #ff3f6c) 12%, var(--apex-card-bg, #ffffff));
                        border-color: var(--brand-ink, #ff3f6c);
                        color: var(--brand-ink, #ff3f6c);
                        font-weight: 600;
                    }
                    .perm-pill.disabled {
                        cursor: not-allowed;
                        opacity: 0.55;
                    }
                </style>
            @endif
        </div>
    </div>
</div>

@include('admin.media.modal')
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const appearanceForm = document.getElementById('appearanceForm');
    const preview = document.getElementById('customThemePreview');
    if (appearanceForm && preview) {
        appearanceForm.querySelectorAll('input[type="color"]').forEach(input => {
            const updatePreview = () => {
                preview.style.setProperty('--preview-' + input.dataset.color, input.value);
                if (input.nextElementSibling) input.nextElementSibling.textContent = input.value;
            };
            input.addEventListener('input', () => {
                updatePreview();
                const customRadio = document.getElementById('appearance-custom');
                if (customRadio) customRadio.checked = true;
            });
            updatePreview();
        });
    }

    const checkboxes = document.querySelectorAll('.module-perm-checkbox');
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
            if (icon) icon.className = nextState ? 'fa-solid fa-chevron-down ms-1' : 'fa-solid fa-chevron-right ms-1';
            document.querySelectorAll(`[data-parent-module="${parentKey}"]`).forEach(subWrap => {
                subWrap.classList.toggle('d-none', !nextState);
            });
        });
    });

    document.querySelectorAll('.row-master-toggle').forEach(master => {
        master.addEventListener('change', function () {
            const card = this.closest('[data-module-card]');
            if (!card) return;
            const onlyOwn = card.querySelectorAll(':scope > .d-flex .module-perm-checkbox, :scope > .perm-pill .module-perm-checkbox');
            const targets = onlyOwn.length ? onlyOwn : card.querySelectorAll('.module-perm-checkbox');
            targets.forEach(cb => {
                if (!cb.disabled) cb.checked = this.checked;
            });
            syncRowMaster(card);
        });
    });

    checkboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            syncRowMaster(this.closest('[data-module-card]'));
        });
    });

    document.querySelectorAll('.group-toggle-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const grp = this.getAttribute('data-group');
            const grpCbs = Array.from(document.querySelectorAll(`.module-perm-checkbox[data-group="${grp}"]`)).filter(cb => !cb.disabled);
            const allChecked = grpCbs.length > 0 && grpCbs.every(cb => cb.checked);
            grpCbs.forEach(cb => { cb.checked = !allChecked; });
            document.querySelectorAll(`[data-module-card][data-group="${grp}"]`).forEach(syncRowMaster);
        });
    });

    document.getElementById('modPermSearch')?.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.perm-module-block').forEach(block => {
            const label = block.getAttribute('data-mod-label') || '';
            const subLabels = Array.from(block.querySelectorAll('.perm-submodule-row')).map(el => el.getAttribute('data-mod-label') || '').join(' ');
            const match = q === '' || label.includes(q) || subLabels.includes(q);
            block.classList.toggle('d-none', !match);
        });
    });

    document.getElementById('modSelectAll')?.addEventListener('click', () => {
        checkboxes.forEach(cb => { if (!cb.disabled) cb.checked = true; });
        document.querySelectorAll('[data-module-card]').forEach(syncRowMaster);
    });
    document.getElementById('modDeselectAll')?.addEventListener('click', () => {
        checkboxes.forEach(cb => { if (!cb.disabled) cb.checked = false; });
        document.querySelectorAll('[data-module-card]').forEach(syncRowMaster);
    });
});
</script>
@endpush
@endsection
