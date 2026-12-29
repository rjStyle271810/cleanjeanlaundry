@php
    $allowedTags = ['div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'span'];
    $headingTag = in_array($tag ?? 'div', $allowedTags, true) ? ($tag ?? 'div') : 'div';
    $class = trim((string) ($class ?? ''));
    $data = $data ?? (\App\Models\AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)->where('field_name', 'why_section')->first()?->formatted_value ?? []);
    $items = is_array($data['why_highlights'] ?? null) ? $data['why_highlights'] : [];
@endphp
<section class="whychoose section{{ $class !== '' ? ' ' . $class : '' }}">
    <div class="container">
        <div class="sm_content">
            @if(filled($data['why_eyebrow'] ?? null))
                <div class="title">{{ $data['why_eyebrow'] }}</div>
            @endif
            @if(filled($data['why_title'] ?? null))
                <{{ $headingTag }} class="heading">{{ $data['why_title'] }}</{{ $headingTag }}>
            @endif
            @if(filled($data['why_content'] ?? null))
                <div class="editor-text">
                    <p>{!! nl2br(e($data['why_content'])) !!}</p>
                </div>
            @endif
        </div>
        @if(!empty($items))
            <div class="whychoose_list">
                @foreach($items as $item)
                    <div class="smbox">
                        @if(filled($item['title'] ?? null))<div class="title">{{ $item['title'] }}</div>@endif
                        @if(filled($item['description'] ?? null))
                            <div class="editor-text"><p>{!! nl2br(e($item['description'])) !!}</p></div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
