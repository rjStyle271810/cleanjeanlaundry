@extends('layouts.admin')

@section('title', $currentOptionsPage->title ?? 'Global Options Page')
@section('page-title', $currentOptionsPage->title ?? 'General Settings')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div>
        <h4 class="fw-bold mb-1">{{ $currentOptionsPage->title }}</h4>
        <p class="text-muted small mb-0">{{ $currentOptionsPage->description ?: 'Configure global options accessible anywhere on the frontend.' }}</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        @if(auth()->user()?->isSuperAdmin())
            <a href="{{ route('admin.acf.create') }}" class="btn btn-sm btn-outline-secondary">
                + New Field Group
            </a>
        @endif
        <button type="submit" form="optionsForm" class="btn btn-sm btn-brand">
            Save Changes
        </button>
    </div>
</div>

{{-- Options Pages Tabs --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 border-bottom pb-2">
    <ul class="nav nav-pills gap-1">
        @foreach($optionsPages as $optPage)
            <li class="nav-item">
                <a class="nav-link py-1.5 px-3 small fw-semibold {{ $optPage->id === $currentOptionsPage->id ? 'active btn-brand text-white' : 'text-secondary bg-light border' }}"
                   href="{{ route('admin.options.index', ['slug' => $optPage->slug]) }}">
                    {{ $optPage->menu_title ?: $optPage->title }}
                </a>
            </li>
        @endforeach
    </ul>
    <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
        @if(auth()->user()?->isSuperAdmin())
            <button type="button"
                    class="btn btn-sm btn-light border d-inline-flex align-items-center gap-2 text-secondary fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#globalAccessModal"
                    title="View Global Access code snippets">
                <svg width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" class="text-primary">
                    <circle cx="12" cy="12" r="10"></circle>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"></path>
                </svg>
                <span>Global Access</span>
            </button>
            @if($currentOptionsPage->slug !== 'global_options')
                <form method="POST" action="{{ route('admin.options.pages.destroy', $currentOptionsPage) }}" class="ms-1" onsubmit="event.preventDefault(); showCustomConfirm('Delete Options Page', 'Delete {{ $currentOptionsPage->title }}?', () => this.submit());">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none p-0 small">Delete this Options Page</button>
                </form>
            @endif
        @endif
    </div>
</div>

<form method="POST" action="{{ route('admin.options.update', ['slug' => $currentOptionsPage->slug]) }}" id="optionsForm">
    @csrf

    <div class="row g-4">
        <div class="col-12">
            @if(isset($matchingGroups) && $matchingGroups->isNotEmpty())
                @include('admin.acf.metabox', ['matchingGroups' => $matchingGroups, 'fieldValues' => $fieldValues ?? []])
                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-brand px-4">
                        Save Changes
                    </button>
                </div>
            @else
                <div class="apex-card p-5 text-center">
                    <h5 class="fw-bold mb-2">No Field Groups Assigned to "{{ $currentOptionsPage->title }}"</h5>
                    <p class="text-muted small mb-4">
                        Create or edit an ACF Field Group and set its <strong>Location Rule</strong> to:
                        <code>Options Page is equal to {{ $currentOptionsPage->title }}</code>.
                    </p>
                    @if(auth()->user()?->isSuperAdmin())
                        <a href="{{ route('admin.acf.create') }}" class="btn btn-brand btn-sm">+ Create Field Group for {{ $currentOptionsPage->title }}</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</form>

{{-- Add New Options Page Modal --}}
<div class="modal fade" id="addOptionsPageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.options.pages.store') }}" class="modal-content border-0 shadow-lg">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add New Options Page</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Page Title *</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. SEO Settings" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Menu Label</label>
                    <input type="text" name="menu_title" class="form-control" placeholder="e.g. SEO Settings (optional)">
                </div>
                <div class="mb-0">
                    <label class="form-label small fw-bold">Description</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Optional description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-brand">Create Options Page</button>
            </div>
        </form>
    </div>
</div>

@include('admin.media.modal')

@if(auth()->user()?->isSuperAdmin())
{{-- Global Access Info Modal --}}
<div class="modal fade" id="globalAccessModal" tabindex="-1" aria-labelledby="globalAccessModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden">
            <div class="modal-header border-bottom bg-light-subtle px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center flex-shrink-0 rounded-circle bg-primary-subtle text-primary" style="width: 36px; height: 36px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="10"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"></path>
                        </svg>
                    </span>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="globalAccessModalLabel">Global Access Reference</h6>
                        <p class="text-muted mb-0" style="font-size: 0.78rem;">Use these helpers to read saved option values anywhere on the frontend.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 d-grid gap-3">
                @php
                    $globalSnippets = [
                        [
                            'title' => 'ACF Helper',
                            'desc' => 'Standard ACF-style getter for any option field.',
                            'code' => "get_field('key', 'option')",
                        ],
                        [
                            'title' => 'Option Helper',
                            'desc' => 'Dedicated shorthand helper for global options.',
                            'code' => "option_field('key')",
                        ],
                        [
                            'title' => 'Blade Shared Variable',
                            'desc' => 'Preloaded global array available in all Blade views.',
                            'code' => '{{ $site_options[\'key\'] ?? \'\' }}',
                        ],
                    ];
                @endphp

                @foreach($globalSnippets as $snippet)
                    <div class="border rounded-3 p-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <div class="fw-semibold small text-dark">{{ $snippet['title'] }}</div>
                                <div class="text-muted" style="font-size: 0.76rem;">{{ $snippet['desc'] }}</div>
                            </div>
                            <button type="button"
                                    class="btn btn-sm btn-white border px-2 py-1 d-inline-flex align-items-center gap-1 text-secondary js-copy-snippet"
                                    data-snippet="{{ $snippet['code'] }}"
                                    style="font-size: 0.74rem;">
                                <svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                                </svg>
                                <span>Copy</span>
                            </button>
                        </div>
                        <pre class="mb-0 p-2 rounded bg-white border font-monospace small text-dark overflow-auto"><code>{{ $snippet['code'] }}</code></pre>
                    </div>
                @endforeach
            </div>
            <div class="modal-footer border-top bg-light-subtle px-4 py-2.5">
                <button type="button" class="btn btn-sm btn-light border px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@pushOnce('scripts')
<script>
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.js-copy-snippet');
        if (!btn) return;
        const text = btn.getAttribute('data-snippet') || '';
        const label = btn.querySelector('span');
        const markCopied = () => {
            if (label) label.textContent = 'Copied!';
            btn.classList.add('text-success', 'border-success');
            setTimeout(() => {
                if (label) label.textContent = 'Copy';
                btn.classList.remove('text-success', 'border-success');
            }, 1500);
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(markCopied);
        } else {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); markCopied(); } catch (_) {}
            ta.remove();
        }
    });
</script>
@endPushOnce
@endif
@endsection

