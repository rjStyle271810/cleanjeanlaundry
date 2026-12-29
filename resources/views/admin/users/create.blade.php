@extends('layouts.admin')

@section('title', 'Add New User')
@section('page-title', 'Add New User')

@section('content')
<div class="apex-card">
    <div class="apex-card-header d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold m-0">Create New Team User</h6>
            <small class="text-muted">Add a staff account with login username, email, and role assignment</small>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light border">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Users
        </a>
    </div>
    <div class="apex-card-body p-4">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label for="first_name" class="form-label small fw-bold text-uppercase text-secondary">First Name *</label>
                    <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="first_name" name="first_name" value="{{ old('first_name') }}" required placeholder="e.g. Sarah">
                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="last_name" class="form-label small fw-bold text-uppercase text-secondary">Last Name *</label>
                    <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="last_name" name="last_name" value="{{ old('last_name') }}" required placeholder="e.g. Jenkins">
                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label for="username" class="form-label small fw-bold text-uppercase text-secondary">Username *</label>
                    <input type="text" class="form-control font-monospace @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" oninput="this.value=this.value.replace(/\s+/g,'')" required placeholder="e.g. sarah_jenkins">
                    <small class="text-muted" style="font-size: 0.72rem;">No spaces allowed.</small>
                    @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="email" class="form-label small fw-bold text-uppercase text-secondary">Email Address *</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required placeholder="e.g. s.jenkins@saybrightfuture.test">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="password" class="form-label small fw-bold text-uppercase text-secondary">Initial Password *</label>
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" required minlength="8" placeholder="Minimum 8 characters">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="role" class="form-label small fw-bold text-uppercase text-secondary">Role Assignment *</label>
                    <select class="form-select @error('role') is-invalid @enderror" id="role" name="role" required>
                        <option value="superadmin" @selected(old('role') === 'superadmin')>Superadmin (Full Access)</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                        <option value="editor" @selected(old('role', 'editor') === 'editor')>Editor (Content &amp; Pages)</option>
                    </select>
                    @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label for="status" class="form-label small fw-bold text-uppercase text-secondary">Account Status *</label>
                    <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="phone" class="form-label small fw-bold text-uppercase text-secondary">Contact Phone</label>
                    <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone') }}" placeholder="e.g. 0402 933 561">
                </div>
                <div class="col-md-6">
                    <label for="job_title" class="form-label small fw-bold text-uppercase text-secondary">Job Title / Designation</label>
                    <input type="text" class="form-control" id="job_title" name="job_title" value="{{ old('job_title') }}" placeholder="e.g. Content Editor">
                </div>
            </div>

            <div class="mb-4">
                <label for="bio" class="form-label small fw-bold text-uppercase text-secondary">Staff Notes / Bio</label>
                <textarea class="form-control" id="bio" name="bio" rows="3" placeholder="Position, specialization or responsibilities">{{ old('bio') }}</textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand px-4 py-2">Create User Account</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-light border px-3 py-2">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
