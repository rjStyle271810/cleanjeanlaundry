@extends('layouts.admin')

@section('title', 'SMTP Configuration')
@section('page-title', 'SMTP Configuration')

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="apex-card">
            <div class="apex-card-header">
                <div>
                    <h6 class="fw-bold m-0"><i class="fa-solid fa-envelope-circle-check me-2"></i>SMTP Mail Server Settings</h6>
                    <small class="text-muted">All fields are required. Frontend enquiry emails use this configuration dynamically.</small>
                </div>
            </div>
            <div class="apex-card-body p-4">
                <form method="POST" action="{{ route('admin.smtp.update') }}" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="mail_mailer">Mail Driver *</label>
                        <select class="form-select @error('mail_mailer') is-invalid @enderror" id="mail_mailer" name="mail_mailer" required>
                            @foreach(['smtp' => 'SMTP', 'sendmail' => 'Sendmail', 'log' => 'Log (Local Debug)'] as $k => $v)
                                <option value="{{ $k }}" @selected(old('mail_mailer', $smtp['mail_mailer'] ?? 'smtp') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        @error('mail_mailer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label fw-semibold" for="mail_host">SMTP Host *</label>
                        <input type="text" class="form-control @error('mail_host') is-invalid @enderror" id="mail_host" name="mail_host"
                               value="{{ old('mail_host', $smtp['mail_host'] ?? '') }}" placeholder="smtp.gmail.com" required>
                        @error('mail_host')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="mail_port">SMTP Port *</label>
                        <input type="number" class="form-control @error('mail_port') is-invalid @enderror" id="mail_port" name="mail_port"
                               value="{{ old('mail_port', $smtp['mail_port'] ?? '587') }}" placeholder="587" required>
                        @error('mail_port')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="mail_username">SMTP Username *</label>
                        <input type="text" class="form-control @error('mail_username') is-invalid @enderror" id="mail_username" name="mail_username"
                               value="{{ old('mail_username', $smtp['mail_username'] ?? '') }}" placeholder="your-email@domain.com" required>
                        @error('mail_username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="mail_password">SMTP Password / App Password *</label>
                        <input type="password" class="form-control @error('mail_password') is-invalid @enderror" id="mail_password" name="mail_password"
                               autocomplete="new-password" @required(empty($smtp['mail_password']))>
                        @error('mail_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="mail_encryption">Encryption *</label>
                        <select class="form-select @error('mail_encryption') is-invalid @enderror" id="mail_encryption" name="mail_encryption" required>
                            @foreach(['tls' => 'TLS', 'ssl' => 'SSL', 'none' => 'None'] as $k => $v)
                                <option value="{{ $k }}" @selected(old('mail_encryption', $smtp['mail_encryption'] ?? 'tls') === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                        @error('mail_encryption')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="mail_from_address">From Email Address *</label>
                        <input type="email" class="form-control @error('mail_from_address') is-invalid @enderror" id="mail_from_address" name="mail_from_address"
                               value="{{ old('mail_from_address', $smtp['mail_from_address'] ?? '') }}" placeholder="info@sayobrightfuture.com.au" required>
                        @error('mail_from_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="mail_from_name">From Name *</label>
                        <input type="text" class="form-control @error('mail_from_name') is-invalid @enderror" id="mail_from_name" name="mail_from_name"
                               value="{{ old('mail_from_name', $smtp['mail_from_name'] ?? 'Sayo Bright Future Support') }}" required>
                        @error('mail_from_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save SMTP Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="apex-card">
            <div class="apex-card-header">
                <h6 class="fw-bold m-0"><i class="fa-solid fa-paper-plane me-2"></i>Send Test Email</h6>
            </div>
            <div class="apex-card-body p-4">
                <form method="POST" action="{{ route('admin.smtp.test') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold" for="test_email">Recipient Email *</label>
                        <input type="email" class="form-control" id="test_email" name="test_email" placeholder="test@example.com" required>
                    </div>
                    <button type="submit" class="btn btn-outline-brand">
                        <i class="fa-solid fa-paper-plane me-1"></i> Send Test Email
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

