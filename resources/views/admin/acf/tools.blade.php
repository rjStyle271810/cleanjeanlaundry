@extends('layouts.admin')

@section('title', 'Tools | ACF')
@section('page-title', 'Tools')

@section('content')
@include('admin.acf.partials.subnav')

<div class="row g-4">
    {{-- Export Card --}}
    <div class="col-lg-7">
        <div class="apex-card h-100">
            <div class="apex-card-header">
                <h6 class="fw-bold m-0"><i class="fa-solid fa-download me-2"></i>Export</h6>
            </div>
            <div class="apex-card-body p-4">
                <form method="POST" action="{{ route('admin.acf.tools.export') }}" id="acfExportForm">
                    @csrf
                    <label class="form-label fw-semibold mb-2">Select Field Groups</label>
                    <div class="border rounded p-3 bg-body-tertiary mb-3">
                        <label class="form-check-label d-inline-flex align-items-center gap-2 fw-semibold mb-3" style="font-size: 1rem;">
                            <input type="checkbox" class="form-check-input mt-0" id="toggleAllAcfExport">
                            <span>Toggle All</span>
                        </label>

                        @if($fieldGroups->isEmpty())
                            <p class="text-muted small mb-0">No ACF Field Groups found.</p>
                        @else
                            <div class="row g-2">
                                @foreach($fieldGroups as $group)
                                    <div class="col-sm-6 col-md-4">
                                        <label class="form-check-label d-flex align-items-center gap-2" style="font-size: 0.95rem;">
                                            <input type="checkbox" class="form-check-input mt-0 acf-export-cb" name="group_ids[]" value="{{ $group->id }}">
                                            <span class="text-truncate" title="{{ $group->title }}">{{ $group->title }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-brand px-4" @disabled($fieldGroups->isEmpty())>
                        <i class="fa-solid fa-download me-2"></i>Export As JSON
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Import Card --}}
    <div class="col-lg-5">
        <div class="apex-card h-100">
            <div class="apex-card-header">
                <h6 class="fw-bold m-0"><i class="fa-solid fa-upload me-2"></i>Import</h6>
            </div>
            <div class="apex-card-body p-4">
                <form method="POST" action="{{ route('admin.acf.tools.import') }}" enctype="multipart/form-data">
                    @csrf
                    <label class="form-label fw-semibold" for="import_file">Select File</label>
                    <div class="border rounded p-3 bg-body-tertiary mb-3">
                        <input type="file" class="d-none" id="import_file" name="import_file" accept=".json,application/json" required>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <button type="button" class="btn btn-outline-brand btn-sm px-3 fw-semibold" onclick="document.getElementById('import_file').click()">
                                <i class="fa-solid fa-folder-open me-1"></i> Choose File
                            </button>
                            <span class="small text-muted" id="acfImportFileName">No file chosen</span>
                        </div>
                        <small class="text-muted d-block mt-2">Upload a JSON file exported from ACF Tools (e.g. from staging) to create or update field groups.</small>
                    </div>
                    <button type="submit" class="btn btn-brand px-4">
                        <i class="fa-solid fa-upload me-2"></i>Import JSON
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const toggleAll = document.getElementById('toggleAllAcfExport');
    const boxes = [...document.querySelectorAll('.acf-export-cb')];
    toggleAll?.addEventListener('change', () => {
        boxes.forEach(cb => { cb.checked = toggleAll.checked; });
    });
    boxes.forEach(cb => {
        cb.addEventListener('change', () => {
            if (toggleAll) {
                toggleAll.checked = boxes.length > 0 && boxes.every(b => b.checked);
            }
        });
    });

    const importInput = document.getElementById('import_file');
    const importName = document.getElementById('acfImportFileName');
    importInput?.addEventListener('change', () => {
        if (importName) {
            importName.textContent = importInput.files?.[0]?.name || 'No file chosen';
        }
    });
});
</script>
@endsection
