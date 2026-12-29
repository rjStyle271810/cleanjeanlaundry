@extends('layouts.admin')

@section('title', 'Inquiry Details #' . $inquiry->id)
@section('page-title', 'Inquiry Details #' . $inquiry->id)

@php
    $rawMessage = trim((string) ($inquiry->message ?? ''));
    $lines = preg_split("/\r\n|\n|\r/", $rawMessage) ?: [];
    $parsedFields = [];
    $customerNote = '';
    $isStructured = false;

    $redundantKeys = ['first name', 'last name', 'full name', 'name', 'email', 'email address', 'phone', 'phone number', 'nn', 'ne'];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        if (preg_match('/^([A-Za-z][A-Za-z0-9\s\/_-]{1,40}):\s*(.*)$/', $line, $m)) {
            $isStructured = true;
            $key = trim($m[1]);
            $val = trim($m[2]);
            $lowerKey = strtolower($key);
            if (in_array($lowerKey, ['message', 'comments', 'comment', 'notes', 'note'], true)) {
                $customerNote = $val;
            } elseif (!in_array($lowerKey, $redundantKeys, true) && $val !== '') {
                $parsedFields[$key] = $val;
            }
        } elseif ($isStructured && $customerNote !== '') {
            $customerNote .= "\n" . $line;
        }
    }

    if (!$isStructured) {
        $customerNote = $rawMessage;
    }

    $initials = collect(explode(' ', trim((string) $inquiry->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'IN';
@endphp

@section('content')
<style>
    .inq-header {
        padding: 20px 24px;
        background: linear-gradient(135deg, #faf8ff 0%, #f8fafc 100%);
        border-bottom: 1px solid #e5e7eb;
    }
    .inq-avatar {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        background: linear-gradient(135deg, #b82973 0%, #6b3fa0 100%);
        color: #ffffff;
        font-weight: 700;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        box-shadow: 0 6px 14px rgba(107, 63, 160, 0.22);
    }
    .inq-section-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin-bottom: 12px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .inq-info-tile {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        gap: 12px;
        height: 100%;
    }
    .inq-info-icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.9rem;
    }
    .inq-detail-tile {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 16px;
        height: 100%;
    }
    .inq-message-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #8b3a8e;
        border-radius: 12px;
        padding: 18px 20px;
        color: #1e293b;
        font-size: 0.95rem;
        line-height: 1.65;
        white-space: pre-wrap;
    }
</style>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="apex-card mb-4 overflow-hidden">
            {{-- Header --}}
            <div class="inq-header d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="inq-avatar">{{ $initials }}</div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="fw-bold m-0 text-dark">{{ $inquiry->name }}</h5>
                            @if($inquiry->service)
                                <span class="badge rounded-pill px-3 py-1 fw-semibold"
                                      style="background: rgba(139, 58, 142, 0.1); color: #7c2d82; font-size: 0.74rem;">
                                    {{ ucfirst($inquiry->service) }}
                                </span>
                            @endif
                        </div>
                        <div class="text-muted small mt-1">
                            <i class="fa-regular fa-clock me-1"></i>{{ $inquiry->created_at->format('M j, Y \a\t g:i A') }}
                            <span class="mx-1">·</span>
                            <span>{{ $inquiry->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                </div>
                <span class="status-pill {{ $inquiry->status }}">
                    ● {{ ucfirst(str_replace('_', ' ', $inquiry->status)) }}
                </span>
            </div>

            <div class="apex-card-body p-4">
                {{-- Contact & Metadata --}}
                <div class="mb-4">
                    <div class="inq-section-label">
                        <i class="fa-regular fa-address-card"></i>
                        <span>Contact &amp; Lead Info</span>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="inq-info-tile">
                                <div class="inq-info-icon" style="background: #eef2ff; color: #4f46e5;">
                                    <i class="fa-solid fa-envelope"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Email Address</div>
                                    <a href="mailto:{{ $inquiry->email }}" class="text-decoration-none fw-semibold small text-dark text-break">{{ $inquiry->email }}</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="inq-info-tile">
                                <div class="inq-info-icon" style="background: #ecfdf5; color: #059669;">
                                    <i class="fa-solid fa-phone"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Phone Number</div>
                                    @if($inquiry->phone)
                                        <a href="tel:{{ $inquiry->phone }}" class="text-decoration-none fw-semibold small text-dark">{{ $inquiry->phone }}</a>
                                    @else
                                        <span class="text-muted small">Not provided</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="inq-info-tile">
                                <div class="inq-info-icon" style="background: #fff7ed; color: #ea580c;">
                                    <i class="fa-regular fa-calendar"></i>
                                </div>
                                <div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Submitted On</div>
                                    <div class="small fw-semibold text-dark">{{ $inquiry->created_at->format('l, F j, Y') }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="inq-info-tile">
                                <div class="inq-info-icon" style="background: #f1f5f9; color: #475569;">
                                    <i class="fa-solid fa-globe"></i>
                                </div>
                                <div>
                                    <div class="text-muted text-uppercase fw-bold" style="font-size: 0.68rem;">Originating IP</div>
                                    <code class="small">{{ $inquiry->ip_address ?? '127.0.0.1' }}</code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Schedule / Extra Submission Details --}}
                @if(!empty($parsedFields))
                    <div class="mb-4 pt-3 border-top">
                        <div class="inq-section-label">
                            <i class="fa-solid fa-clipboard-list"></i>
                            <span>Request Details</span>
                        </div>
                        <div class="row g-3">
                            @foreach($parsedFields as $fieldLabel => $fieldVal)
                                <div class="col-sm-6">
                                    <div class="inq-detail-tile">
                                        <div class="text-muted fw-bold text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.04em;">{{ $fieldLabel }}</div>
                                        <div class="fw-semibold text-dark mt-1" style="font-size: 0.95rem; word-break: break-word;">{{ $fieldVal }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Customer Message --}}
                @if($customerNote !== '')
                    <div class="pt-3 border-top">
                        <div class="inq-section-label">
                            <i class="fa-regular fa-comment-dots"></i>
                            <span>Customer Message</span>
                        </div>
                        <div class="inq-message-box">{{ $customerNote }}</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a href="{{ route('admin.inquiries.index') }}" class="btn btn-light border">
                <i class="fa-solid fa-arrow-left me-1"></i> Back to Inquiries
            </a>
            <div class="d-flex gap-2">
                <a href="mailto:{{ $inquiry->email }}" class="btn btn-outline-primary btn-sm px-3 py-2 d-inline-flex align-items-center gap-2">
                    <i class="fa-solid fa-reply"></i>
                    <span>Reply via Email</span>
                </a>
                @if($inquiry->phone)
                    <a href="tel:{{ $inquiry->phone }}" class="btn btn-outline-success btn-sm px-3 py-2 d-inline-flex align-items-center gap-2">
                        <i class="fa-solid fa-phone"></i>
                        <span>Call Client</span>
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="apex-card">
            <div class="apex-card-header">
                <h6 class="fw-bold m-0">Update Status &amp; Admin Notes</h6>
            </div>
            <div class="apex-card-body">
                <form method="POST" action="{{ route('admin.inquiries.update-status', $inquiry) }}">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label for="status" class="form-label small fw-bold text-uppercase text-secondary">Lead Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="new" {{ $inquiry->status === 'new' ? 'selected' : '' }}>New (Pending Action)</option>
                            <option value="in_progress" {{ $inquiry->status === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                            <option value="contacted" {{ $inquiry->status === 'contacted' ? 'selected' : '' }}>Contacted / Followed Up</option>
                            <option value="closed" {{ $inquiry->status === 'closed' ? 'selected' : '' }}>Closed / Completed</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="admin_notes" class="form-label small fw-bold text-uppercase text-secondary">Internal Staff Notes</label>
                        <textarea name="admin_notes" id="admin_notes" rows="4" class="form-control" placeholder="Add follow-up notes, phone call logs, or assigned staff...">{{ old('admin_notes', $inquiry->admin_notes) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-brand w-100">Save Lead Changes</button>
                </form>

                <hr class="my-4">

                <form method="POST" action="{{ route('admin.inquiries.destroy', $inquiry) }}" onsubmit="event.preventDefault(); showCustomConfirm('Delete Inquiry', 'Are you sure you want to delete this inquiry record?', () => this.submit());">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger w-100">Delete Inquiry</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
