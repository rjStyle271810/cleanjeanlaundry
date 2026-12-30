@extends('theme.layout')

@section('content')
@php
    $hero = (array) ($resolved['wedding_hero'] ?? []);
    $heroBg = $resolveBannerImageUrl($hero['image'] ?? null);
    $heroEyebrow = trim((string) ($hero['eyebrow'] ?? ''));
    $heroTitle = trim((string) ($hero['title'] ?? ''));
    $heroContent = (string) ($hero['content'] ?? '');
    $heroBtn = (array) ($hero['button'] ?? []);
    $heroBtnUrl = $resolveLink($heroBtn['url'] ?? null);
    $heroBtnTitle = trim((string) ($heroBtn['title'] ?? ''));

    $counters = is_array($resolved['wedding_counter'] ?? null) ? $resolved['wedding_counter'] : [];

    $care = (array) ($resolved['wedding_care'] ?? []);
    $careEyebrow = trim((string) ($care['eyebrow'] ?? ''));
    $careTitle = trim((string) ($care['title'] ?? ''));
    $careContent = (string) ($care['content'] ?? '');
    $careHighlights = is_array($care['highlights'] ?? null) ? $care['highlights'] : [];

    $proc = (array) ($resolved['wedding_process'] ?? []);
    $procImg = $resolveBannerImageUrl($proc['image'] ?? null);
    $procEyebrow = trim((string) ($proc['eyebrow'] ?? ''));
    $procTitle = trim((string) ($proc['title'] ?? ''));
    $procContent = (string) ($proc['content'] ?? '');
    $procSteps = is_array($proc['steps'] ?? null) ? $proc['steps'] : [];

    $usp = (array) ($resolved['wedding_usp'] ?? []);
    $uspBg = $resolveBannerImageUrl($usp['background_image'] ?? null);
    $uspEyebrow = trim((string) ($usp['eyebrow'] ?? ''));
    $uspTitle = trim((string) ($usp['title'] ?? ''));
    $uspContent = (string) ($usp['content'] ?? '');
    $uspItems = is_array($usp['items'] ?? null) ? $usp['items'] : [];

    $cta = (array) ($resolved['wedding_cta'] ?? []);
    $ctaBg = $resolveBannerImageUrl($cta['background_image'] ?? null);
    $ctaTitle = trim((string) ($cta['title'] ?? ''));
    $ctaContent = (string) ($cta['content'] ?? '');
    $ctaBtn = (array) ($cta['button'] ?? []);
    $ctaBtnUrl = $resolveLink($ctaBtn['url'] ?? null);
    $ctaBtnTitle = trim((string) ($ctaBtn['title'] ?? ''));
@endphp

<div class="cjl-wedding">
    @if($heroBg || $heroEyebrow !== '' || $heroTitle !== '' || trim(strip_tags($heroContent)) !== '' || ($heroBtnTitle !== '' && $heroBtnUrl !== ''))
        <section class="cjl-wedding__hero">
            @if($heroBg)
                <img class="cjl-wedding__hero-bg" src="{{ $heroBg }}" alt="{{ $heroTitle ?: $page->title }}" fetchpriority="high" loading="eager">
            @endif
            <div class="container">
                <div class="cjl-wedding__intro">
                    @if($heroEyebrow !== '')<div class="title">{{ $heroEyebrow }}</div>@endif
                    @if($heroTitle !== '')<h1 class="heading">{{ $heroTitle }}</h1>@endif
                    @if(trim(strip_tags($heroContent)) !== '')
                        <div class="editor-text">{!! \App\Support\RichText::render($heroContent) !!}</div>
                    @endif
                    @if($heroBtnTitle !== '' && $heroBtnUrl !== '')
                        <div class="btn-wrap left">
                            <a class="cj-btn-discover" href="{{ $heroBtnUrl }}" @if(($heroBtn['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $heroBtnTitle }}</a>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    @if(!empty($counters))
        <section class="counter section cjl-wedding__counter">
            <div class="container">
                <div class="countergrid">
                    @foreach($counters as $c)
                        @php $cIcon = $resolveBannerImageUrl($c['icon'] ?? null); @endphp
                        <div class="rj_box border-none countBox">
                            <div class="countitem">
                                @if($cIcon)
                                    <span class="icon"><img src="{{ $cIcon }}" alt="{{ $c['label'] ?? '' }}" width="30" height="30" loading="lazy"></span>
                                @endif
                                <div>
                                    @if(filled($c['number'] ?? null))
                                        <div class="num"><span class="count" data-count="{{ (int) $c['number'] }}">0</span>@if(filled($c['suffix'] ?? null))<em>{{ $c['suffix'] }}</em>@endif</div>
                                    @endif
                                    @if(filled($c['label'] ?? null))<div class="text">{{ $c['label'] }}</div>@endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($careEyebrow !== '' || $careTitle !== '' || trim(strip_tags($careContent)) !== '' || !empty($careHighlights))
        <section class="section cjl-wedding__care-section">
            <div class="container">
                @if($careEyebrow !== '' || $careTitle !== '' || trim(strip_tags($careContent)) !== '')
                    <div class="cjl-wedding__care">
                        @if($careEyebrow !== '' || $careTitle !== '')
                            <div class="cjl-wedding__care-head">
                                @if($careEyebrow !== '')<div class="title">{{ $careEyebrow }}</div>@endif
                                @if($careTitle !== '')<h2 class="heading">{{ $careTitle }}</h2>@endif
                            </div>
                        @endif
                        @if(trim(strip_tags($careContent)) !== '')
                            <div class="editor-text">{!! \App\Support\RichText::render($careContent) !!}</div>
                        @endif
                    </div>
                @endif
                @if(!empty($careHighlights))
                    <div class="cjl-wedding__highlights">
                        @foreach($careHighlights as $hl)
                            <div class="cjl-wedding__card">
                                @if(filled($hl['number'] ?? null))<span class="cjl-wedding__card-num">{{ $hl['number'] }}</span>@endif
                                @if(filled($hl['title'] ?? null))<h3 class="cjl-wedding__card-title">{{ $hl['title'] }}</h3>@endif
                                @if(filled($hl['description'] ?? null))<div class="editor-text"><p>{{ $hl['description'] }}</p></div>@endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if($procImg || $procEyebrow !== '' || $procTitle !== '' || trim(strip_tags($procContent)) !== '' || !empty($procSteps))
        <section class="workprocess cjl-wedding__process">
            <div class="container">
                <div class="row align-items-center">
                    @if($procImg)
                        <div class="col-lg-4">
                            <figure class="workprocess_img_res cjl-wedding__process-img">
                                <img src="{{ $procImg }}" alt="{{ $procTitle ?: $page->title }}" loading="lazy">
                            </figure>
                        </div>
                    @endif
                    <div class="{{ $procImg ? 'col-lg-8' : 'col-12' }}">
                        @if($procEyebrow !== '')<div class="title">{{ $procEyebrow }}</div>@endif
                        @if($procTitle !== '')<h2 class="heading">{{ $procTitle }}</h2>@endif
                        @if(trim(strip_tags($procContent)) !== '')
                            <div class="editor-text">{!! \App\Support\RichText::render($procContent) !!}</div>
                        @endif
                        @if(!empty($procSteps))
                            <ul class="steps">
                                @foreach($procSteps as $st)
                                    @php $stIcon = $resolveBannerImageUrl($st['icon'] ?? null); @endphp
                                    <li>
                                        @if($stIcon)<div class="icon"><img src="{{ $stIcon }}" alt="{{ $st['title'] ?? '' }}" loading="lazy"></div>@endif
                                        <div class="process">
                                            @if(filled($st['title'] ?? null))<div class="title">{{ $st['title'] }}</div>@endif
                                            @if(filled($st['description'] ?? null))<div class="editor-text"><p>{{ $st['description'] }}</p></div>@endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if($uspEyebrow !== '' || $uspTitle !== '' || trim(strip_tags($uspContent)) !== '' || !empty($uspItems))
        <section class="whychoose section cjl-wedding__usp" @if($uspBg) style="background-image: url({{ $uspBg }});" @endif>
            <div class="container">
                @if($uspEyebrow !== '' || $uspTitle !== '' || trim(strip_tags($uspContent)) !== '')
                    <div class="sm_content">
                        @if($uspEyebrow !== '')<div class="title">{{ $uspEyebrow }}</div>@endif
                        @if($uspTitle !== '')<h2 class="heading">{{ $uspTitle }}</h2>@endif
                        @if(trim(strip_tags($uspContent)) !== '')
                            <div class="editor-text">{!! \App\Support\RichText::render($uspContent) !!}</div>
                        @endif
                    </div>
                @endif
                @if(!empty($uspItems))
                    <div class="whychoose_list">
                        @foreach($uspItems as $u)
                            <div class="smbox">
                                @if(filled($u['title'] ?? null))<div class="title">{{ $u['title'] }}</div>@endif
                                @if(filled($u['description'] ?? null))<div class="editor-text"><p>{{ $u['description'] }}</p></div>@endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    @if($ctaTitle !== '' || trim(strip_tags($ctaContent)) !== '' || ($ctaBtnTitle !== '' && $ctaBtnUrl !== ''))
        <section class="section cjl-wedding__enquiry-section">
            <div class="container">
                <div class="cjl-wedding__panel" @if($ctaBg) style="background-image: url({{ $ctaBg }});" @endif>
                    <div class="cjl-wedding__panel-copy">
                        @if($ctaTitle !== '')<h2 class="heading w">{{ $ctaTitle }}</h2>@endif
                        @if(trim(strip_tags($ctaContent)) !== '')
                            <div class="editor-text w">{!! \App\Support\RichText::render($ctaContent) !!}</div>
                        @endif
                    </div>
                    @if($ctaBtnTitle !== '' && $ctaBtnUrl !== '')
                        <a class="cj-btn-discover" href="{{ $ctaBtnUrl }}" @if(($ctaBtn['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $ctaBtnTitle }}</a>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
@endsection
