@extends('layouts.admin')

@section('title', ($entry->exists ? $entry->title : 'Add New ' . $postType->singular_label) . ' | ' . $postType->plural_label)
@section('page-title', $entry->exists ? $entry->title : 'Add New ' . $postType->singular_label)
@if($entry->exists)
    @section('page-title-actions')
        <a href="{{ route('admin.cpt.create', $postType->post_type_key) }}" class="btn btn-sm btn-outline-brand">+ Add New {{ $postType->singular_label }}</a>
    @endsection
@endif

@section('content')
<form method="POST" action="{{ $entry->exists ? route('admin.cpt.update', [$postType->post_type_key, $entry->id]) : route('admin.cpt.store', $postType->post_type_key) }}">
    @csrf
    @if($entry->exists) @method('PUT') @endif

    <div class="cms-editor-layout">
        <div data-editor-main="cpt_{{ $postType->post_type_key }}">
            <div class="apex-card mb-3" data-editor-panel="main-content" data-editor-locked="top">
                <div class="apex-card-body">
                    @if($postType->supportsFeature('title'))
                        <label class="form-label fw-semibold" for="title">Title</label>
                        <input class="form-control form-control-lg fw-semibold mb-2" id="title" name="title"
                               value="{{ old('title', $entry->title) }}" maxlength="255" required>
                    @else
                        <input type="hidden" name="title" value="{{ old('title', $entry->title ?: $postType->singular_label) }}">
                    @endif

                    @if($postType->publicly_queryable)
                        <div class="mb-3">
                            @include('admin.partials.permalink-field', [
                                'prefix' => ($postType->url_mode === 'slug_only' ? rtrim(url('/'), '/') : rtrim(url($postType->effectiveBaseSlug()), '/')).'/',
                                'slugValue' => old('slug', $entry->slug),
                                'isSaved' => (bool) $entry->exists,
                            ])
                        </div>
                    @else
                        <input type="hidden" name="slug" value="{{ old('slug', $entry->slug) }}">
                    @endif

                    @if($postType->supportsFeature('excerpt'))
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="excerpt">Excerpt</label>
                            <textarea class="form-control" id="excerpt" name="excerpt" rows="2">{{ old('excerpt', $entry->excerpt) }}</textarea>
                        </div>
                    @endif

                    @if($postType->supportsFeature('editor'))
                        <div class="mt-2">
                            @include('admin.partials.classic-editor', ['editorName' => 'content', 'editorValue' => old('content', $entry->content)])
                        </div>
                    @endif
                </div>
            </div>

            @if(isset($matchingGroups) && $matchingGroups->isNotEmpty())
                @include('admin.acf.metabox', ['matchingGroups' => $matchingGroups, 'fieldValues' => $fieldValues ?? []])
            @endif

            @if(($postType->is_public ?? true) && ($postType->publicly_queryable ?? true))
                <div class="apex-card mt-4">
                    <div class="apex-card-header">
                        <h2 class="h6 mb-0 fw-bold">SEO &amp; Social</h2>
                    </div>
                    <div class="apex-card-body p-4">
                        @include('admin.partials.seo-editor', ['record' => $entry, 'isService' => false, 'slugInMainEditor' => true])
                    </div>
                </div>
            @endif
        </div>

        <aside data-editor-sidebar="cpt_{{ $postType->post_type_key }}" data-sticky-sidebar>
            <div class="apex-card mb-3" data-editor-panel="publish">
                <div class="apex-card-header d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Publish</h2>
                </div>
                <div class="apex-card-body p-3 d-grid gap-3">
                    <div>
                        <label for="status" class="form-label small fw-semibold text-secondary mb-1">Status</label>
                        <select id="status" name="status" class="form-select form-select-sm">
                            @foreach(['published' => 'Published', 'draft' => 'Draft'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $entry->exists ? $entry->status : 'published') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($postType->hierarchical)
                        <div>
                            <label for="parent_id" class="form-label small fw-semibold text-secondary mb-1">Parent</label>
                            <select id="parent_id" name="parent_id" class="form-select form-select-sm">
                                <option value="">None (Top level)</option>
                                @foreach($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected((int) old('parent_id', $entry->parent_id) === $parent->id)>{{ $parent->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    @if($postType->supportsFeature('page_attributes'))
                        <div>
                            <label for="sort_order" class="form-label small fw-semibold text-secondary mb-1">Display order</label>
                            <input id="sort_order" name="sort_order" type="number" min="0" max="99999" class="form-control form-control-sm" value="{{ old('sort_order', $entry->sort_order ?? 0) }}">
                        </div>
                    @endif

                    @include('admin.partials.publish-dates', ['record' => $entry])

                    <button type="submit" class="btn btn-brand w-100">
                        {{ ($entry->exists && $entry->status === 'published') ? 'Update' : 'Publish' }}
                    </button>
                    @if($entry->exists)
                        @include('admin.partials.publish-trash-action', ['formId' => 'trashCptEntryForm', 'label' => $postType->singular_label])
                    @endif
                </div>
            </div>

            @foreach($taxonomies as $tax)
                @php
                    $selectedTerms = old('categories.' . $tax->taxonomy_key, (array) ($entry->categories[$tax->taxonomy_key] ?? []));
                    $terms = $termsByTax[$tax->taxonomy_key] ?? collect();
                @endphp
                <div class="apex-card mb-3" data-editor-panel="tax_{{ $tax->taxonomy_key }}">
                    <div class="apex-card-header d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0">{{ $tax->plural_label }}</h2>
                        <a href="{{ route('admin.cpt.taxonomy', [$postType->post_type_key, $tax->taxonomy_key]) }}" target="_blank" class="small text-decoration-none">+ Manage</a>
                    </div>
                    <div class="apex-card-body">
                        @if($tax->hierarchical)
                            <div style="max-height: 220px; overflow-y: auto;">
                                @forelse($terms as $term)
                                    <label class="form-check-label d-flex align-items-center gap-2 mb-1 small">
                                        <input type="checkbox" class="form-check-input mt-0"
                                               name="categories[{{ $tax->taxonomy_key }}][]"
                                               value="{{ $term->slug }}"
                                               @checked(in_array($term->slug, $selectedTerms, true))>
                                        <span>{{ $term->name }}</span>
                                    </label>
                                @empty
                                    <p class="text-muted small mb-0">No terms yet.</p>
                                @endforelse
                            </div>
                        @else
                            <div class="cpt-tag-widget" data-tax-key="{{ $tax->taxonomy_key }}">
                                <div class="d-flex flex-wrap gap-1 mb-2" data-tag-chips>
                                    @foreach($selectedTerms as $tVal)
                                        @php $tObj = $terms->firstWhere('slug', $tVal); @endphp
                                        <span class="badge bg-brand text-white d-inline-flex align-items-center gap-1 py-1 px-2" data-tag-chip="{{ $tVal }}">
                                            <span>{{ $tObj?->name ?? $tVal }}</span>
                                            <button type="button" class="btn-close btn-close-white" style="font-size: 0.55rem;" aria-label="Remove"></button>
                                            <input type="hidden" name="categories[{{ $tax->taxonomy_key }}][]" value="{{ $tVal }}">
                                        </span>
                                    @endforeach
                                </div>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control" placeholder="Add {{ strtolower($tax->singular_label) }} & press Enter..." data-tag-input>
                                    <button type="button" class="btn btn-outline-brand" data-tag-add>Add</button>
                                </div>
                                @if($terms->isNotEmpty())
                                    <div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1">
                                        @foreach($terms->take(15) as $term)
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 small" style="font-size: 0.72rem;"
                                                    data-tag-suggest="{{ $term->slug }}" data-tag-label="{{ $term->name }}">
                                                + {{ $term->name }}
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            @if($postType->supportsFeature('featured_image'))
                @include('admin.partials.cms-image', ['imageField' => 'image', 'imageValue' => $entry->image ?? null, 'imageLabel' => 'Featured image'])
            @endif
            @if($postType->supportsFeature('banner_image'))
                @include('admin.partials.cms-image', ['imageField' => 'banner_image', 'imageValue' => $entry->banner_image ?? null, 'imageLabel' => 'Banner image'])
            @endif
            @if($postType->supportsFeature('mobile_banner'))
                @include('admin.partials.cms-image', ['imageField' => 'mobile_image', 'imageValue' => $entry->mobile_image ?? null, 'imageLabel' => 'Mobile banner'])
            @endif
        </aside>
    </div>
</form>

@if($entry->exists)
    <form method="POST" action="{{ route('admin.cpt.destroy', [$postType->post_type_key, $entry->id]) }}" id="trashCptEntryForm" class="d-none">
        @csrf
        @method('DELETE')
    </form>
@endif

@include('admin.media.modal')
<script>
document.querySelectorAll('.cpt-tag-widget').forEach(widget => {
    const taxKey = widget.dataset.taxKey;
    const chipsBox = widget.querySelector('[data-tag-chips]');
    const input = widget.querySelector('[data-tag-input]');
    const addBtn = widget.querySelector('[data-tag-add]');

    const addTag = (rawLabel, explicitSlug = null) => {
        const label = String(rawLabel || '').trim();
        if (!label) return;
        const slug = explicitSlug || label.toLowerCase().replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-') || label.toLowerCase();
        if (chipsBox.querySelector(`[data-tag-chip="${CSS.escape(slug)}"]`)) return;
        const chip = document.createElement('span');
        chip.className = 'badge bg-brand text-white d-inline-flex align-items-center gap-1 py-1 px-2';
        chip.dataset.tagChip = slug;
        chip.innerHTML = `<span></span><button type="button" class="btn-close btn-close-white" style="font-size: 0.55rem;" aria-label="Remove"></button><input type="hidden" name="categories[${taxKey}][]" value="">`;
        chip.querySelector('span').textContent = label;
        chip.querySelector('input').value = slug;
        chip.querySelector('button').addEventListener('click', () => chip.remove());
        chipsBox.appendChild(chip);
    };

    chipsBox.querySelectorAll('[data-tag-chip] button').forEach(btn => {
        btn.addEventListener('click', () => btn.closest('[data-tag-chip]').remove());
    });

    const commitInput = () => {
        String(input.value || '').split(',').forEach(part => addTag(part));
        input.value = '';
    };

    input?.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            commitInput();
        }
    });
    addBtn?.addEventListener('click', commitInput);
    widget.querySelectorAll('[data-tag-suggest]').forEach(btn => {
        btn.addEventListener('click', () => addTag(btn.dataset.tagLabel, btn.dataset.tagSuggest));
    });
});
</script>
@endsection
