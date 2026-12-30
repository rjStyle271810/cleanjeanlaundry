@foreach($items as $item)
    <?php $image = $images->get($item['image'] ?? null); ?>
    @if($kind === 'hero_slides')
        <?php $bgUrl = $item['bg_url'] ?? ($image?->url ?? null); ?>
        <div class="banneritem" @if($bgUrl) style="background: url('{{ $bgUrl }}') no-repeat center !important; background-size: cover !important;" @endif @if(!empty($item['mobile_url'])) data-mobile-bg="{{ $item['mobile_url'] }}" @endif>
            <div class="bannerwrap"><div class="container"><div class="bannertext-wrap">
                @if(filled($item['title'] ?? null))<div class="bannerheading">{{ $item['title'] }}</div>@endif
                @if(filled($item['subtitle'] ?? null) || filled($item['content'] ?? null) || filled($item['note'] ?? null))
                    <div class="bannertext">
                        @if(filled($item['subtitle'] ?? null))<p class="mb-0"><strong>{{ $item['subtitle'] }}</strong></p>@endif
                        @if(filled($item['content'] ?? null)){!! \App\Support\RichText::render(html_entity_decode((string) $item['content'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) !!}@endif
                        @if(filled($item['note'] ?? null))<p>{{ $item['note'] }}</p>@endif
                    </div>
                @endif
                @php
                    $primary = (array) ($item['primary_button'] ?? $item['button'] ?? []);
                    $secondary = (array) ($item['secondary_button'] ?? []);
                    $primaryUrl = $resolveLink($primary['url'] ?? null);
                    $secondaryUrl = $resolveLink($secondary['url'] ?? null);
                @endphp
                @if((filled($primaryUrl) && filled($primary['title'] ?? null)) || (filled($secondaryUrl) && filled($secondary['title'] ?? null)))
                    <div class="btn_wrap d-flex flex-wrap gap-2">
                        @if(filled($primaryUrl) && filled($primary['title'] ?? null))
                            <a href="{{ $primaryUrl }}" class="cj-btn-banner" @if(($primary['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $primary['title'] }}</a>
                        @endif
                        @if(filled($secondaryUrl) && filled($secondary['title'] ?? null))
                            <a href="{{ $secondaryUrl }}" class="cj-btn-banner" @if(($secondary['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $secondary['title'] }}</a>
                        @endif
                    </div>
                @endif
            </div></div></div>
        </div>
    @elseif($kind === 'pricing')
        <?php $pricingImgUrl = $item['image_url'] ?? ($image?->url ?? null); ?>
        <div class="col-lg-4 col-md-6">
            <div class="productbox">
                @if($pricingImgUrl)<figure class="productimage"><img src="{{ $pricingImgUrl }}" alt="{{ $item['image_alt'] ?? ($item['title'] ?? '') }}"></figure>@endif
                <div class="content">
                    <div class="name">{{ $item['title'] ?? '' }}</div>
                    <div class="cost">{{ $item['price'] ?? '' }}</div>
                </div>
            </div>
        </div>
    @else
        <?php $avatarUrl = $item['image_url'] ?? ($image?->url ?? null); ?>
        <div class="testimonialbox">
            <div class="editor-text"><p>{{ $item['content'] ?? '' }}</p></div>
            <div class="name">{{ $item['title'] ?? '' }}</div>
            @if(filled($item['role'] ?? null))<div class="role">{{ $item['role'] }}</div>@endif
            @if($avatarUrl)<figure class="profile"><img src="{{ $avatarUrl }}" alt="{{ $item['title'] ?? 'Customer' }}"></figure>@endif
        </div>
    @endif
@endforeach
