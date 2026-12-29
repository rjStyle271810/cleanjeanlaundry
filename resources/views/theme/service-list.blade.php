@foreach($services as $service)
    @php($image = $images->get($service->image))
    <div class="{{ !empty($slider) ? 'items' : 'col-lg-4 col-md-6' }}">
        <div class="servicebox">
            @if($image)
                <figure class="icon"><img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $image->title }}"></figure>
            @endif
            <div class="title">{{ $service->title }}</div>
            @if($service->short_description)
                <div class="text"><p>{{ strip_tags($service->short_description) }}</p></div>
            @endif
            @if($label)
                <div class="btn-wrap"><a href="{{ \App\Support\ContentPermalink::url($service) }}" class="cj-btn-learn">{{ $label }}</a></div>
            @endif
        </div>
    </div>
@endforeach
