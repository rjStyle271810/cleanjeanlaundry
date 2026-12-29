@php
    $class = trim((string) ($class ?? ''));
    $data = $data ?? (\App\Models\AcfFieldValue::where('entity_type', 'option')->where('entity_id', 0)->where('field_name', 'counter_section')->first()?->formatted_value ?? []);
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];
@endphp
@if(!empty($items))
<section class="counter section{{ $class !== '' ? ' ' . $class : '' }}">
    <div class="container">
        <div class="countergrid">
            @foreach($items as $item)
                @php
                    $iconVal = $item['icon'] ?? null;
                    $iconMedia = ctype_digit((string) $iconVal) ? \App\Models\Media::find((int) $iconVal) : null;
                    $iconUrl = $iconMedia?->url ?: (is_string($iconVal) && $iconVal !== '' ? (str_starts_with($iconVal, 'http') || str_starts_with($iconVal, '/') ? $iconVal : asset($iconVal)) : null);
                @endphp
                <div class="rj_box border-none countBox">
                    <div class="countitem">
                        @if($iconUrl)
                            <span class="icon">
                                <img src="{{ $iconUrl }}" alt="{{ $iconMedia?->alt_text ?: 'icon' }}">
                            </span>
                        @endif
                        <div>
                            <div class="num">
                                <span class="count" data-count="{{ (int) ($item['number'] ?? 0) }}">0</span>
                                @if(filled($item['suffix'] ?? null))<em>{{ $item['suffix'] }}</em>@endif
                            </div>
                            <div class="text">{{ $item['label'] ?? '' }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif
