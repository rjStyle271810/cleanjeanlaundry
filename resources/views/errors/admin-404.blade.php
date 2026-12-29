@extends('layouts.admin')

@section('title', '404 - Page Not Found')
@section('page-title', 'Page Not Found')

@section('content')
<div class="apex-card border-0 shadow-sm">
    <div class="apex-card-body py-5 px-4 text-center" style="min-height: 62vh; display: flex; align-items: center; justify-content: center;">
        <div class="mx-auto" style="max-width: 520px;">
            <img src="{{ asset('assets/images/404-admin.svg') }}"
                 alt="404 Page Not Found"
                 class="img-fluid mb-4"
                 style="max-width: 280px; height: auto;">

            <div class="mb-2">
                <span class="badge rounded-pill px-3 py-1 fw-semibold"
                      style="background: rgba(144, 52, 127, 0.1); color: var(--brand-ink, #90347f); font-size: 0.75rem; letter-spacing: 0.05em;">
                    ERROR 404
                </span>
            </div>

            <h3 class="fw-bold mb-2">This Page or Module Is Unavailable</h3>
            <p class="text-muted mb-4" style="line-height: 1.6;">
                The admin page you requested could not be found. It may have been disabled, moved, or the URL might be incorrect.
            </p>

            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-brand px-4">
                    <i class="fa-solid fa-house me-1"></i> Back to Dashboard
                </a>
                <button type="button" onclick="history.back()" class="btn btn-light border px-4">
                    <i class="fa-solid fa-arrow-left me-1"></i> Go Back
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
