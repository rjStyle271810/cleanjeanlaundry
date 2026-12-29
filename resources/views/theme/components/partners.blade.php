@php
    $allowedTags = ['div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span'];
    $headingTag = in_array($tag ?? 'div', $allowedTags, true) ? ($tag ?? 'div') : 'div';
    $class = trim((string) ($class ?? ''));
    $data = $data ?? (\App\Models\AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)->where('field_name', 'partners_section')->first()?->formatted_value ?? []);
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
@endphp
<section class="partner section{{ $class !== '' ? ' ' . $class : '' }}">
    <div class="container">
        <div class="sm_content">
            @if(filled($data['eyebrow'] ?? null))
                <div class="title">{{ $data['eyebrow'] }}</div>
            @endif
            @if(filled($data['title'] ?? null))
                <{{ $headingTag }} class="heading">{{ $data['title'] }}</{{ $headingTag }}>
            @endif
        </div>
        @if(!empty($items))
            <div class="client_list">
                <div class="client_slider owl-carousel">
                    @foreach($items as $item)
                        @php
                            $imgVal = $item['image'] ?? null;
                            $imgMedia = ctype_digit((string) $imgVal) ? \App\Models\Media::find((int) $imgVal) : null;
                            $imgUrl = $imgMedia?->url ?: (is_string($imgVal) && $imgVal !== '' ? (str_starts_with($imgVal, 'http') || str_starts_with($imgVal, '/') ? $imgVal : asset($imgVal)) : null);
                            $linkUrl = filled($item['url'] ?? null) ? $item['url'] : '#';
                        @endphp
                        @if($imgUrl)
                            <a href="{{ $linkUrl }}" class="client_img">
                                <img src="{{ $imgUrl }}" alt="{{ $imgMedia?->alt_text ?: ($imgMedia?->title ?: 'Partner') }}">
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
