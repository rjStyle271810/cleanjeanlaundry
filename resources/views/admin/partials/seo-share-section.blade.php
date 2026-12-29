<div data-share-section="og">
    <div class="row g-4 align-items-start">
        <div class="col-lg-7 d-grid gap-3">
            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="og_title">Social Title</label>
                <input class="form-control" id="og_title" name="og_title" maxlength="255"
                       value="{{ old('og_title', $record?->og_title) }}" placeholder="Title when shared on Facebook, LinkedIn, or X">
            </div>

            <div>
                <label class="form-label small fw-semibold text-secondary mb-1" for="og_description">Social Description</label>
                <textarea class="form-control" id="og_description" name="og_description" rows="3"
                          placeholder="Description shown in social media cards">{{ old('og_description', $record?->og_description) }}</textarea>
            </div>

            <div>
                <div class="form-label small fw-semibold text-secondary mb-1">Social Image</div>
                @include('admin.partials.image-field', ['fieldName' => 'og_image', 'fieldId' => 'og_image',
                    'fieldValue' => old('og_image', $record?->og_image), 'fieldLabel' => 'Social image'])
            </div>

            @php
                $xCard = old('twitter_card', $record?->twitter_card ?? 'summary_large_image');
                $xTitle = old('twitter_title', $record?->twitter_title);
                $xDescription = old('twitter_description', $record?->twitter_description);
                $xImage = old('twitter_image', $record?->twitter_image);
            @endphp
            @if($xCard === 'summary' || filled($xTitle) || filled($xDescription) || filled($xImage))
                <details class="seo-x-overrides border rounded-2 p-2 bg-light-subtle">
                    <summary class="small fw-semibold text-secondary" style="cursor:pointer;">X (Twitter) Overrides</summary>
                    <div class="d-grid gap-2 mt-2">
                        <p class="small text-muted mb-0">Clear an override to use the shared social value.</p>
                        <div>
                            <label class="form-label small mb-1" for="twitter_title">X title</label>
                            <input class="form-control form-control-sm" id="twitter_title" name="twitter_title" maxlength="255" value="{{ $xTitle }}">
                        </div>
                        <div>
                            <label class="form-label small mb-1" for="twitter_description">X description</label>
                            <textarea class="form-control form-control-sm" id="twitter_description" name="twitter_description" rows="2">{{ $xDescription }}</textarea>
                        </div>
                        <div>
                            <div class="form-label small fw-semibold mb-1">X image</div>
                            @include('admin.partials.image-field', ['fieldName' => 'twitter_image', 'fieldId' => 'twitter_image',
                                'fieldValue' => $xImage, 'fieldLabel' => 'X image'])
                        </div>
                        <div>
                            <label class="form-label small mb-1" for="twitter_card">X card type</label>
                            <select class="form-select form-select-sm" id="twitter_card" name="twitter_card">
                                <option value="summary_large_image" @selected($xCard === 'summary_large_image')>Large image</option>
                                <option value="summary" @selected($xCard === 'summary')>Summary</option>
                            </select>
                        </div>
                    </div>
                </details>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="p-3 rounded-3 border bg-light-subtle">
                <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size:.7rem;letter-spacing:.05em;">Social Share Preview</div>
                <div class="seo-preview seo-share-preview rounded-2 bg-white border shadow-sm overflow-hidden">
                    <img class="seo-share-image w-100" data-share-image alt="" style="max-height:170px;object-fit:cover;">
                    <div class="seo-share-copy p-3">
                        <div class="small text-muted text-break mb-1" style="font-size:.72rem;" data-share-url></div>
                        <div class="seo-preview-title fw-semibold" style="font-size:.95rem;" data-share-title></div>
                        <p class="small text-secondary mb-0 mt-1" style="font-size:.8rem;" data-share-description></p>
                    </div>
                </div>
                <p class="small text-muted mb-0 mt-2" style="font-size:.75rem;">Applies to Open Graph and X unless an X override is set.</p>
            </div>
        </div>
    </div>
</div>
