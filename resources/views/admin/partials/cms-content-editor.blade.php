@php
    $groups = ($matchingGroups ?? collect());
    $slug = $record?->slug;
    $origSlug = $record?->original_slug ?? $slug;
    $tpl = $record?->template ?? 'default';
    $isStructuredPage = !$isService && (
        ($record?->exists && is_file(storage_path('app/clean-jean/pages-'.$record->id.'.html')))
        || in_array($origSlug, ['home', 'about', 'our-approach', 'contact', 'faqs'], true)
        || in_array($tpl, ['home', 'about', 'approach', 'contact', 'faqs'], true)
    );
    $permalink = $slug ? \App\Support\ContentPermalink::url($record) : null;
    $servicePt = $isService ? \App\Models\AcfPostType::where('post_type_key', 'services')->first() : null;
    $supTitle = !$isService || !$servicePt || $servicePt->supportsFeature('title');
    $supEditor = !$isService || !$servicePt || $servicePt->supportsFeature('editor');
    $supExcerpt = $isService && (!$servicePt || $servicePt->supportsFeature('excerpt'));
@endphp
<div class="apex-card mb-3" data-editor-panel="main-content" data-editor-locked="top">
    @if($permalink)
        <div class="apex-card-header">
            <h2 class="h6 mb-0">Content</h2>
            <a class="btn btn-sm btn-outline-brand d-inline-flex align-items-center gap-2" href="{{ $permalink }}" target="_blank" rel="noopener">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M13 5h6v6m0-6-9 9m7-1v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1h5"/></svg>
                View
            </a>
        </div>
    @endif
    <div class="apex-card-body">
        @if($supTitle)
            <label class="form-label fw-semibold" for="title">{{ $isService ? 'Title' : 'Page Name' }}</label>
            <input class="form-control form-control-lg fw-semibold" id="title" name="title"
                   value="{{ old('title', $record?->title) }}" maxlength="255" required>
        @else
            <input type="hidden" name="title" value="{{ old('title', $record?->title ?: 'Service') }}">
        @endif
        <div class="mt-2 cms-permalink">
            @if(!$isService && ($record?->exists && \App\Support\ContentPermalink::isHomePage($record) || in_array($slug, ['blog', 'services'], true)))
                <span class="small text-muted"><strong class="text-dark">Permalink:</strong> <a href="{{ $permalink }}" target="_blank" rel="noopener" class="text-decoration-underline text-primary text-break">{{ $permalink }}</a></span>
            @elseif($record?->exists)
                @include('admin.partials.permalink-field', [
                    'prefix' => \App\Support\ContentPermalink::prefix($record),
                    'slugValue' => old('slug', \App\Support\ContentPermalink::editableSlug($record)),
                    'isSaved' => true,
                ])
            @else
                @include('admin.partials.permalink-field', [
                    'prefix' => ($isService && \App\Support\ContentPermalink::urlMode('services') !== 'slug_only' ? rtrim(url(\App\Support\ContentPermalink::baseSlug('services')), '/') : rtrim(url('/'), '/')).'/',
                    'slugValue' => old('slug'),
                    'isSaved' => false,
                ])
            @endif
        </div>
        @if($supExcerpt)
            <div class="mt-3">
                <label class="form-label fw-semibold" for="short_description">Summary</label>
                <textarea class="form-control" id="short_description" name="short_description" rows="2">{{ old('short_description', $record?->short_description) }}</textarea>
            </div>
        @endif
        @if($supEditor)
            <div class="mt-3">
                @include('admin.partials.classic-editor', ['editorName' => $isService ? 'full_description' : 'content', 'editorValue' => $isService ? $record?->full_description : $record?->content])
            </div>
        @endif
    </div>
</div>

@if($groups->isNotEmpty())
    @include('admin.acf.metabox', ['matchingGroups' => $groups])
@endif
@if(!$isService)
    <template id="page-acf-anchor"
              data-acf-metaboxes-url="{{ route('admin.pages.acf-metaboxes') }}"
              data-page-id="{{ $record?->exists ? $record->id : 0 }}"></template>
    @push('scripts')
    <script>
    document.addEventListener('change', async function (event) {
        const templateSelect = event.target?.closest?.('#template');
        if (!templateSelect) return;

        const anchor = document.getElementById('page-acf-anchor');
        const mainCol = anchor?.closest('[data-editor-main]') || anchor?.parentElement;
        if (!anchor || !mainCol) return;

        const url = new URL(anchor.dataset.acfMetaboxesUrl, window.location.origin);
        url.searchParams.set('template', templateSelect.value || 'default');
        url.searchParams.set('page_id', anchor.dataset.pageId || '0');

        mainCol.querySelectorAll(':scope > .acf-metabox').forEach(el => el.style.opacity = '0.55');
        try {
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const html = await res.text();
            mainCol.querySelectorAll(':scope > .acf-metabox').forEach(el => el.remove());

            const temp = document.createElement('div');
            temp.innerHTML = html;
            const seoPanel = mainCol.querySelector(':scope > [data-editor-panel="seo"]');
            [...temp.children].forEach(node => {
                if (seoPanel) seoPanel.before(node);
                else mainCol.appendChild(node);
            });

            if (typeof window.initClassicEditors === 'function') {
                window.initClassicEditors(mainCol);
            }
            if (typeof window.initEditorPanels === 'function') {
                window.initEditorPanels(mainCol);
            }
        } finally {
            mainCol.querySelectorAll(':scope > .acf-metabox').forEach(el => el.style.opacity = '');
        }
    });
    </script>
    @endpush
@endif

<div class="apex-card mb-3" data-editor-panel="seo">
    <div class="apex-card-header d-flex align-items-center justify-content-between">
        <h2 class="h6 mb-0">SEO &amp; Social</h2>
        <span class="badge bg-light text-secondary border small">Search &amp; Sharing</span>
    </div>
    <div class="apex-card-body">
        @include('admin.partials.seo-editor', ['slugInMainEditor' => true])
    </div>
</div>


