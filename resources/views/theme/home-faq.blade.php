<section class="faq section">
    <div class="container">
        <div class="row">
            @if($image)
                <div class="col-lg-6 stickypart">
                    <figure class="stickycontent"><img src="{{ $image->url }}" alt="{{ $image->alt_text ?: $image->title }}"></figure>
                </div>
            @endif
            <div class="{{ $image ? 'col-lg-6' : 'col-12' }}">
                @if(filled($section['eyebrow'] ?? null))<div class="title">{{ $section['eyebrow'] }}</div>@endif
                @if(filled($section['title'] ?? null))<h2 class="heading">{{ $section['title'] }}</h2>@endif
                @if(filled($section['content'] ?? null))<div class="editor-text"><p>{{ $section['content'] }}</p></div>@endif
                @include('theme.faq-items', ['showNumbers' => false])
                @if(filled($button['url'] ?? null) && filled($button['title'] ?? null))
                    <div class="btn-wrap left">
                        <a href="{{ $button['url'] }}" class="cj-btn-discover" @if(($button['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $button['title'] }}</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
