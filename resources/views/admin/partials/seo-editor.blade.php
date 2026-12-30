@php
    $embeddedInTabs = $embeddedInTabs ?? false;
    $isBlogPost = $record instanceof \App\Models\SectionPost;
    $isBlogCategory = $record instanceof \App\Models\BlogCategory;
    $isBlogTag = $record instanceof \App\Models\BlogTag;
    $isTerm = $record instanceof \App\Models\Term;
    $isCptEntry = $record instanceof \App\Models\CustomPostEntry;
    $publishedUrl = '';
    if ($record?->slug) {
        if ($isBlogPost) {
            $publishedUrl = \App\Support\ContentPermalink::blogUrl($record);
        } elseif ($isBlogCategory) {
            $publishedUrl = url('/blog/category/' . $record->slug);
        } elseif ($isBlogTag) {
            $publishedUrl = url('/blog/tag/' . $record->slug);
        } elseif ($isTerm) {
            $publishedUrl = $record->taxonomy === 'service_category'
                ? url('/services/category/' . $record->slug)
                : url('/category/' . $record->taxonomy . '/' . $record->slug);
        } elseif ($isCptEntry) {
            $publishedUrl = $record->postType
                ? \App\Support\ContentPermalink::customPostUrl($record->postType, $record)
                : url('/' . ltrim((string) $record->post_type, '/') . '/' . $record->slug);
        } else {
            $publishedUrl = \App\Support\ContentPermalink::url($record);
        }
    }
    $seoBaseUrl = url(
        $isService ? '/services'
        : ($isBlogPost ? '/blog'
        : ($isBlogCategory ? '/blog/category'
        : ($isBlogTag ? '/blog/tag'
        : ($isTerm && $record->taxonomy === 'service_category' ? '/services/category' : '/'))))
    );
    $seoTabUid = 'seo_' . ($record?->id ?? 'new');
    $pageIndexVal = old('page_index', isset($record?->page_index) ? ($record->page_index ? '1' : '0') : '1');
@endphp
<div class="seo-editor"
     @unless($embeddedInTabs)
     data-seo-editor
     data-site="{{ \App\Models\Setting::get('site_name', 'Clean Jean Laundry') }}"
     data-site-root="{{ url('/') }}"
     data-published-url="{{ $publishedUrl }}"
     data-base-url="{{ $seoBaseUrl }}"
     data-default-image="{{ asset(($isService || $isBlogPost) ? ($record?->image ?: 'assets/hero.jpg') : 'assets/hero.jpg') }}"
     @endunless>

    @unless($embeddedInTabs)
    <ul class="nav nav-pills gap-2 mb-3 pb-2 border-bottom" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active py-1 px-3 small fw-semibold" id="{{ $seoTabUid }}_search_tab" data-bs-toggle="pill" data-bs-target="#{{ $seoTabUid }}_search" type="button" role="tab" aria-selected="true">
                <i class="fa-solid fa-magnifying-glass me-1"></i> Search &amp; SEO
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link py-1 px-3 small fw-semibold" id="{{ $seoTabUid }}_social_tab" data-bs-toggle="pill" data-bs-target="#{{ $seoTabUid }}_social" type="button" role="tab" aria-selected="false">
                <i class="fa-solid fa-share-nodes me-1"></i> Social Appearance
            </button>
        </li>
    </ul>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="{{ $seoTabUid }}_search" role="tabpanel">
    @endunless

    <div class="row g-4 align-items-start">
        <div class="col-lg-7 d-grid gap-3">
            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="meta_keywords">Focus Keyphrase</label>
                <input class="form-control" id="meta_keywords" name="meta_keywords" maxlength="255"
                       value="{{ old('meta_keywords', $record?->meta_keywords) }}" placeholder="e.g. dry cleaning kildare">
            </div>

            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="meta_title">SEO Title</label>
                <input class="form-control" id="meta_title" name="meta_title" maxlength="255"
                       value="{{ old('meta_title', $record?->meta_title) }}" placeholder="Title shown in search results">
            </div>

            @unless($slugInMainEditor ?? false)
            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="slug">Slug</label>
                <input class="form-control" id="slug" @if($record?->exists) readonly @else name="slug" maxlength="255" placeholder="Generated from the title if left blank" @endif
                       value="{{ old('slug', $record?->slug) }}">
            </div>
            @endunless

            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="meta_description">Meta Description</label>
                <textarea class="form-control" id="meta_description" name="meta_description" rows="3"
                          placeholder="Concise summary for search engines (140–160 characters recommended)">{{ old('meta_description', $record?->meta_description) }}</textarea>
            </div>

            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="canonical_url">Canonical URL Override</label>
                <input class="form-control" id="canonical_url" name="canonical_url" maxlength="255"
                       value="{{ old('canonical_url', $record?->canonical_url) }}" placeholder="Uses the published URL if left blank">
            </div>

            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="page_index">Page Index</label>
                <select class="form-select" id="page_index" name="page_index">
                    <option value="1" @selected((string) $pageIndexVal === '1')>Yes (Allow search engines to index)</option>
                    <option value="0" @selected((string) $pageIndexVal === '0')>No (noindex, nofollow)</option>
                </select>
                <div class="form-text small">Controls search engine indexing for this item when global Search Engine Visibility is enabled.</div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="p-3 rounded-3 border bg-light-subtle">
                <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size:.7rem;letter-spacing:.05em;">Google Search Preview</div>
                <div class="seo-preview p-3 rounded-2 bg-white border shadow-sm" aria-label="Search result preview">
                    <div class="small fw-semibold text-dark mb-1">{{ \App\Models\Setting::get('site_name', 'Clean Jean Laundry') }}</div>
                    <div class="small text-muted text-break mb-1" style="font-size:.75rem;" data-search-url></div>
                    <div class="seo-preview-title fw-semibold" style="color:#1a0dab;font-size:1rem;line-height:1.3;" data-search-title></div>
                    <p class="small text-secondary mt-1 mb-0" style="font-size:.82rem;line-height:1.45;" data-search-description></p>
                </div>
            </div>
        </div>
    </div>

    @unless($embeddedInTabs)
        </div>
        <div class="tab-pane fade" id="{{ $seoTabUid }}_social" role="tabpanel">
            @include('admin.partials.seo-share-section')
        </div>
    </div>
    @endunless
</div>

@push('scripts')
<script src="{{ asset('js/admin-seo-editor.js') }}?v={{ filemtime(public_path('js/admin-seo-editor.js')) }}"></script>
@endpush
