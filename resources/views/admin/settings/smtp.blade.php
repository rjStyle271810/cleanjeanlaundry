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
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="form-label fw-semibold" for="mail_password">SMTP Password / App Password *</label>
                            @if(!empty($smtp['mail_password']))
                                <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">
                                    <i class="fa-solid fa-lock me-1"></i>Saved
                                </span>
                            @endif
                        </div>
                        <input type="password" class="form-control @error('mail_password') is-invalid @enderror" id="mail_password" name="mail_password"
                               autocomplete="new-password"
                               value="{{ !empty($smtp['mail_password']) ? '__SAVED_SECRET__' : '' }}"
                               data-saved-sentinel="{{ !empty($smtp['mail_password']) ? '1' : '0' }}"
                               placeholder="Enter SMTP password or app password"
                               @required(empty($smtp['mail_password']))>
                        @if(!empty($smtp['mail_password']))
                            <div class="form-text text-success">
                                <i class="fa-solid fa-circle-check me-1"></i>Password saved. Leave blank to keep existing, or type a new one to replace it.
                            </div>
                        @endif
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
                    <div class="col-md-12">
                        <label class="form-label fw-semibold" for="admin_notification_email">Admin Notification Email</label>
                        <input type="email" class="form-control @error('admin_notification_email') is-invalid @enderror" id="admin_notification_email" name="admin_notification_email"
                               value="{{ old('admin_notification_email', $smtp['admin_notification_email'] ?? '') }}" placeholder="admin@example.com">
                        <div class="form-text">Website form submissions (Pickup, Schedule, Newsletter, Comment) will be sent to this email. Leave blank to fall back to From Email Address.</div>
                        @error('admin_notification_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Save SMTP Settings
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="apex-card mt-4">
            <div class="apex-card-header">
                <div>
                    <h6 class="fw-bold m-0"><i class="fa-solid fa-shield-halved me-2"></i>Cloudflare Turnstile</h6>
                    <small class="text-muted">Verify public website form submissions using Cloudflare Turnstile anti-bot protection.</small>
                </div>
            </div>
            <div class="apex-card-body p-4">
                <form method="POST" action="{{ route('admin.smtp.turnstile.update') }}" class="row g-3">
                    @csrf
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="turnstile_enabled" name="turnstile_enabled" value="1"
                                   @checked(old('turnstile_enabled', ($turnstile['turnstile_enabled'] ?? '0') === '1'))>
                            <label class="form-check-label fw-semibold" for="turnstile_enabled">
                                Enable Turnstile on public website forms
                            </label>
                        </div>
                        <div class="form-text mt-1">
                            Leave this unchecked while developing on localhost. To enable it on the live site, use the Site Key and Secret Key from the same Cloudflare widget.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="turnstile_site_key">Site Key</label>
                        <input type="text" class="form-control @error('turnstile_site_key') is-invalid @enderror"
                               id="turnstile_site_key" name="turnstile_site_key"
                               value="{{ old('turnstile_site_key', $turnstile['turnstile_site_key'] ?? '') }}"
                               placeholder="0x4AAAAAAA...">
                        @error('turnstile_site_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex align-items-center justify-content-between">
                            <label class="form-label fw-semibold" for="turnstile_secret_key">Secret Key</label>
                            @if(!empty($turnstile['turnstile_secret_key']))
                                <span class="badge bg-success-subtle text-success border border-success-subtle mb-1">
                                    <i class="fa-solid fa-lock me-1"></i>Saved
                                </span>
                            @endif
                        </div>
                        <input type="password" class="form-control @error('turnstile_secret_key') is-invalid @enderror"
                               id="turnstile_secret_key" name="turnstile_secret_key"
                               autocomplete="new-password"
                               value="{{ !empty($turnstile['turnstile_secret_key']) ? '__SAVED_SECRET__' : '' }}"
                               data-saved-sentinel="{{ !empty($turnstile['turnstile_secret_key']) ? '1' : '0' }}"
                               placeholder="Enter Cloudflare Turnstile Secret Key">
                        @if(!empty($turnstile['turnstile_secret_key']))
                            <div class="form-text text-success">
                                <i class="fa-solid fa-circle-check me-1"></i>Secret Key saved. Type a new key to replace it. Enter the matching Secret Key whenever you change the Site Key.
                            </div>
                        @endif
                        @error('turnstile_secret_key')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 pt-2">
                        <button type="submit" class="btn btn-brand px-4">
                            <i class="fa-solid fa-shield-check me-1"></i> Save Turnstile Settings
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

@push('scripts')
<script>
document.querySelectorAll('input[data-saved-sentinel="1"]').forEach((input) => {
    const sentinel = '__SAVED_SECRET__';
    input.addEventListener('focus', () => {
        if (input.dataset.savedSentinel === '1' && input.value === sentinel) {
            input.select();
        }
    });
    input.addEventListener('keydown', (e) => {
        if (input.dataset.savedSentinel === '1' && input.value === sentinel && (e.key === 'Backspace' || e.key === 'Delete')) {
            input.value = '';
            input.dataset.savedSentinel = '0';
            e.preventDefault();
        }
    });
    input.addEventListener('input', () => {
        if (input.dataset.savedSentinel === '1') {
            if (input.value !== sentinel) {
                if (sentinel.includes(input.value)) {
                    input.value = '';
                }
                input.dataset.savedSentinel = '0';
            }
        }
    });
});
</script>
@endpush

