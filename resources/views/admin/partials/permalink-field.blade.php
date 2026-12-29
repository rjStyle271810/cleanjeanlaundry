@php
    $prefix = rtrim((string) ($prefix ?? url('/')), '/') . '/';
    $slugVal = (string) ($slugValue ?? '');
    $isSaved = (bool) ($isSaved ?? false);
@endphp
<div class="d-flex flex-wrap align-items-center gap-1 small text-muted" data-permalink-widget data-prefix="{{ $prefix }}">
    <strong class="text-dark">Permalink:</strong>
    <span data-permalink-display class="d-inline-flex flex-wrap align-items-center gap-2">
        @if($isSaved && $slugVal !== '')
            <a href="{{ $prefix . $slugVal }}" target="_blank" rel="noopener" class="text-decoration-underline text-primary text-break" data-permalink-link>
                <span>{{ $prefix }}</span><strong data-permalink-slug-text>{{ $slugVal }}</strong>
            </a>
        @else
            <span class="text-break" data-permalink-link>
                <span>{{ $prefix }}</span><strong data-permalink-slug-text>{{ $slugVal !== '' ? $slugVal : 'auto-slug' }}</strong>
            </span>
        @endif
        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.75rem;" data-permalink-edit>Edit</button>
    </span>
    <span data-permalink-editor class="d-none d-inline-flex flex-wrap align-items-center gap-1">
        <span class="text-break">{{ $prefix }}</span>
        <input class="form-control form-control-sm d-inline-block px-2 py-0"
               style="width: auto; min-width: 140px; max-width: 240px; height: 26px; font-size: 0.82rem;"
               id="slug" name="slug" maxlength="191" value="{{ $slugVal }}" placeholder="auto-slug">
        <button type="button" class="btn btn-sm btn-outline-brand py-0 px-2" style="font-size: 0.75rem;" data-permalink-ok>OK</button>
        <button type="button" class="btn btn-sm btn-link text-secondary p-0 ms-1 text-decoration-none" style="font-size: 0.75rem;" data-permalink-cancel>Cancel</button>
    </span>
</div>
