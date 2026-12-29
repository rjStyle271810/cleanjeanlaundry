@extends('layouts.admin')
@section('title', 'Media Uploads')
@section('page-title', 'Media Uploads')
@section('content')
<section class="apex-card media-workspace">
    <div class="media-workspace-toolbar">
        @include('admin.media.tabs', ['activeView' => 'uploads'])
    </div>
    <div class="p-3">
        <form method="POST" action="{{ route('admin.media.store') }}" data-import-url="{{ route('admin.media.import-image') }}" enctype="multipart/form-data" id="uploadMediaForm">
            @csrf
            <div class="upload-dropzone media-upload-zone p-4 d-flex flex-column align-items-center justify-content-center" id="dropzoneBox">
                <div class="mb-2">
                    <span class="rounded-circle bg-brand-subtle text-brand d-inline-flex p-3">
                        <svg width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                    </span>
                </div>
                <h6 class="fw-bold mb-1">Drop files or a browser image here</h6>
                <p class="text-muted small mb-2">Images, PDFs, video, and audio. JPEG and PNG images are converted to WebP.</p>
                <p class="text-muted small mb-3" style="font-size: 0.75rem;">Paste a copied image with Ctrl+V (⌘V on Mac). Max 50 MB per file.</p>
                <input type="file" name="file" id="mediaFileInput" class="d-none" multiple>
                
                <button type="button" class="btn btn-sm btn-outline-brand px-3" onclick="document.getElementById('mediaFileInput').click()">Browse files</button>
            </div>
        </form>
        </div>
    <ul id="uploadQueue" aria-label="Upload progress" class="list-unstyled px-3"></ul>
</section>
@endsection
@push('scripts')
<script src="{{ asset('assets/admin/js/media-uploads.js') }}" defer></script>
@endpush
