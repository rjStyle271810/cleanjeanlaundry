@extends('layouts.admin')

@section('title', 'Auth Settings')
@section('page-title', 'Auth Settings')

@section('content')
@php
    $adminLoginPath = trim((string) \App\Models\Setting::get('admin_login_path', 'manage'), '/') ?: 'manage';
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h4 fw-bold mb-1">Auth Settings <span class="badge bg-danger-subtle text-danger ms-2">Superadmin Only</span></h1>
        <p class="text-muted small mb-0">Customize hero illustrations, headings, and descriptions for the admin sign-in pages.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-sm btn-outline-secondary" href="{{ url('/' . $adminLoginPath) }}" target="_blank" rel="noopener">
            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Preview /{{ $adminLoginPath }}
        </a>
    </div>
</div>

<form method="POST" action="{{ route('admin.settings.auth.update') }}">
    @csrf

    <div class="apex-card">
        <div class="apex-card-header border-bottom-0 pb-0 pt-3 px-4">
            <ul class="nav nav-tabs card-header-tabs" id="authSettingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active fw-semibold" id="tab-admin-auth-btn" data-bs-toggle="tab"
                            data-bs-target="#tab-admin-auth" type="button" role="tab"
                            aria-controls="tab-admin-auth" aria-selected="true">
                        <i class="fa-solid fa-shield-halved me-2 text-primary"></i>Admin Portal Auth
                        <span class="badge bg-light text-dark border ms-1">/{{ $adminLoginPath }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <div class="apex-card-body p-4 border-top">
            <div class="tab-content" id="authSettingsTabContent">
                {{-- Tab 1: Admin Portal (/manage) --}}
                <div class="tab-pane fade show active" id="tab-admin-auth" role="tabpanel" aria-labelledby="tab-admin-auth-btn" tabindex="0">
                    <p class="text-muted small mb-4">Controls the left hero panel illustration, title, and description on Admin Login, Register, and Forgot Password screens.</p>
                    <div class="row g-4">
                {{-- Admin Login --}}
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                        <h6 class="fw-bold mb-3"><i class="fa-solid fa-right-to-bracket me-1 text-primary"></i> Login Screen</h6>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Illustration / Image</label>
                            @include('admin.partials.image-field', [
                                'fieldName' => 'auth_admin_login_image',
                                'fieldId' => 'auth_admin_login_image',
                                'fieldValue' => old('auth_admin_login_image', $values['auth_admin_login_image'] ?? ''),
                                'fieldLabel' => 'Admin Login Image',
                            ])
                        </div>
                        <div class="mb-3">
                            <label for="auth_admin_login_title" class="form-label fw-semibold small">Hero Title</label>
                            <input type="text" class="form-control" id="auth_admin_login_title" name="auth_admin_login_title"
                                   value="{{ old('auth_admin_login_title', $values['auth_admin_login_title'] ?? '') }}"
                                   placeholder="{{ $defaults['auth_admin_login_title'] }}">
                        </div>
                        <div>
                            <label for="auth_admin_login_description" class="form-label fw-semibold small">Hero Description</label>
                            <textarea class="form-control" id="auth_admin_login_description" name="auth_admin_login_description" rows="3"
                                      placeholder="{{ $defaults['auth_admin_login_description'] }}">{{ old('auth_admin_login_description', $values['auth_admin_login_description'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Admin Register --}}
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                        <h6 class="fw-bold mb-3"><i class="fa-solid fa-user-plus me-1 text-primary"></i> Register Screen</h6>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Illustration / Image</label>
                            @include('admin.partials.image-field', [
                                'fieldName' => 'auth_admin_register_image',
                                'fieldId' => 'auth_admin_register_image',
                                'fieldValue' => old('auth_admin_register_image', $values['auth_admin_register_image'] ?? ''),
                                'fieldLabel' => 'Admin Register Image',
                            ])
                        </div>
                        <div class="mb-3">
                            <label for="auth_admin_register_title" class="form-label fw-semibold small">Hero Title</label>
                            <input type="text" class="form-control" id="auth_admin_register_title" name="auth_admin_register_title"
                                   value="{{ old('auth_admin_register_title', $values['auth_admin_register_title'] ?? '') }}"
                                   placeholder="{{ $defaults['auth_admin_register_title'] }}">
                        </div>
                        <div>
                            <label for="auth_admin_register_description" class="form-label fw-semibold small">Hero Description</label>
                            <textarea class="form-control" id="auth_admin_register_description" name="auth_admin_register_description" rows="3"
                                      placeholder="{{ $defaults['auth_admin_register_description'] }}">{{ old('auth_admin_register_description', $values['auth_admin_register_description'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Admin Forgot Password --}}
                <div class="col-lg-4">
                    <div class="border rounded-3 p-3 h-100 bg-light-subtle">
                        <h6 class="fw-bold mb-3"><i class="fa-solid fa-key me-1 text-primary"></i> Forgot Password Screen</h6>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Illustration / Image</label>
                            @include('admin.partials.image-field', [
                                'fieldName' => 'auth_admin_forgot_image',
                                'fieldId' => 'auth_admin_forgot_image',
                                'fieldValue' => old('auth_admin_forgot_image', $values['auth_admin_forgot_image'] ?? ''),
                                'fieldLabel' => 'Admin Forgot Password Image',
                            ])
                        </div>
                        <div class="mb-3">
                            <label for="auth_admin_forgot_title" class="form-label fw-semibold small">Hero Title</label>
                            <input type="text" class="form-control" id="auth_admin_forgot_title" name="auth_admin_forgot_title"
                                   value="{{ old('auth_admin_forgot_title', $values['auth_admin_forgot_title'] ?? '') }}"
                                   placeholder="{{ $defaults['auth_admin_forgot_title'] }}">
                        </div>
                        <div>
                            <label for="auth_admin_forgot_description" class="form-label fw-semibold small">Hero Description</label>
                            <textarea class="form-control" id="auth_admin_forgot_description" name="auth_admin_forgot_description" rows="3"
                                      placeholder="{{ $defaults['auth_admin_forgot_description'] }}">{{ old('auth_admin_forgot_description', $values['auth_admin_forgot_description'] ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
                    </div>
                </div>

            </div>
        </div>
        <div class="apex-card-footer px-4 py-3 d-flex justify-content-end border-top">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk me-1"></i> Save Auth Settings
            </button>
        </div>
    </div>
</form>

@include('admin.media.modal')
@endsection

