@php
    $allowedTags = ['div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span'];
    $headingTag = in_array($tag ?? 'div', $allowedTags, true) ? ($tag ?? 'div') : 'div';
    $class = trim((string) ($class ?? ''));
    $data = $data ?? (\App\Models\AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)->where('field_name', 'process_section')->first()?->formatted_value ?? []);
    $sideVal = $data['process_image'] ?? null;
    $sideMedia = ctype_digit((string) $sideVal) ? \App\Models\Media::find((int) $sideVal) : null;
    $sideUrl = $sideMedia?->url ?: (is_string($sideVal) && $sideVal !== '' ? (str_starts_with($sideVal, 'http') || str_starts_with($sideVal, '/') ? $sideVal : asset($sideVal)) : null);
    $steps = is_array($data['process_steps'] ?? null) ? $data['process_steps'] : [];
@endphp
<section class="workprocess{{ $class !== '' ? ' ' . $class : '' }}">
    <div class="container">
        <div class="row">
            @if($sideUrl)
                <div class="col-lg-4">
                    <figure class="workprocess_img_res">
                        <img src="{{ $sideUrl }}" alt="{{ $sideMedia?->alt_text ?: 'How it works' }}">
                    </figure>
                </div>
            @endif
            <div class="{{ $sideUrl ? 'col-lg-8' : 'col-12' }}">
                @if(filled($data['process_eyebrow'] ?? null))
                    <div class="title">{{ $data['process_eyebrow'] }}</div>
                @endif
                @if(filled($data['process_title'] ?? null))
                    <{{ $headingTag }} class="heading">{{ $data['process_title'] }}</{{ $headingTag }}>
                @endif
                <div class="editor-text"></div>
                @if(!empty($steps))
                    <ul class="steps">
                        @foreach($steps as $step)
                            @php
                                $iconVal = $step['icon'] ?? null;
                                $iconMedia = ctype_digit((string) $iconVal) ? \App\Models\Media::find((int) $iconVal) : null;
                                $iconUrl = $iconMedia?->url ?: (is_string($iconVal) && $iconVal !== '' ? (str_starts_with($iconVal, 'http') || str_starts_with($iconVal, '/') ? $iconVal : asset($iconVal)) : null);
                            @endphp
                            <li>
                                @if($iconUrl)
                                    <div class="icon">
                                        <img src="{{ $iconUrl }}" alt="{{ $iconMedia?->alt_text ?: ($step['title'] ?? 'Step icon') }}">
                                    </div>
                                @endif
                                <div class="process">
                                    @if(filled($step['title'] ?? null))<div class="title">{{ $step['title'] }}</div>@endif
                                    @if(filled($step['description'] ?? null))
                                        <div class="editor-text"><p>{!! nl2br(e($step['description'])) !!}</p></div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</section>
