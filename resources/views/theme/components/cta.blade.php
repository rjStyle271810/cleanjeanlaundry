@php
    $allowedTags = ['div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span'];
    $headingTag = in_array($tag ?? 'div', $allowedTags, true) ? ($tag ?? 'div') : 'div';
    $class = trim((string) ($class ?? ''));
    $data = $data ?? (\App\Models\AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)->where('field_name', 'cta_section')->first()?->formatted_value ?? []);
    $bgVal = $data['cta_background_image'] ?? null;
    $bgMedia = ctype_digit((string) $bgVal) ? \App\Models\Media::find((int) $bgVal) : null;
    $bgUrl = $bgMedia?->url ?: (is_string($bgVal) && $bgVal !== '' ? (str_starts_with($bgVal, 'http') || str_starts_with($bgVal, '/') ? $bgVal : asset($bgVal)) : null);
    $button = (array) ($data['cta_button'] ?? []);
    $btnUrl = isset($resolveLink) ? $resolveLink($button['url'] ?? null) : ($button['url'] ?? '');
@endphp
<section class="discover section{{ $class !== '' ? ' ' . $class : '' }}" @if($bgUrl) style="background: url({{ $bgUrl }}) no-repeat center !important; background-size: cover;" @endif>
    <div class="container">
        <div class="sm_content">
            @if(filled($data['cta_title'] ?? null))
                <{{ $headingTag }} class="heading w">{{ $data['cta_title'] }}</{{ $headingTag }}>
            @endif
            <div class="bannertext">
                @if(filled($data['cta_content'] ?? null))
                    <p>{!! nl2br(e($data['cta_content'])) !!}</p>
                @endif
                @if(filled($btnUrl) && filled($button['title'] ?? null))
                    <div class="btn-wrap center">
                        <a class="cj-btn-discover" href="{{ $btnUrl }}" @if(($button['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $button['title'] }}</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
