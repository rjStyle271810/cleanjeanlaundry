@extends('theme.layout')

@section('before_content')
<section class="mainbanner">
    <h1 class="screen-reader-text">{{ $metaTitle ?? ($page->title ?? 'Clean Jean Laundry') }}</h1>
    <div class="owl-carousel owl-theme bannerslider">{!! $tokens['%%CJ_HOME_HERO_SLIDES%%'] ?? '' !!}</div>
</section>
@endsection

@section('content')
{!! $tokens['%%CJ_HOME_ABOUT%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_COUNTER%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_CTA%%'] ?? '' !!}

@php
    $hs = (array) ($resolved['home_services'] ?? []);
    $hsEyebrow = trim((string) ($hs['eyebrow'] ?? ''));
    $hsTitle = trim((string) ($hs['title'] ?? ''));
    $hsContent = (string) ($hs['content'] ?? '');
    $hsBtn = (array) ($hs['button'] ?? []);
    $hsBtnUrl = $resolveLink($hsBtn['url'] ?? null);
    $hsBtnTitle = trim((string) ($hsBtn['title'] ?? ''));
    $hsGrid = $tokens['%%CJ_HOME_SERVICES%%'] ?? '';
@endphp
@if($hsEyebrow !== '' || $hsTitle !== '' || trim(strip_tags($hsContent)) !== '' || trim($hsGrid) !== '')
<section class="service section">
    <div class="container">
        @if($hsEyebrow !== '' || $hsTitle !== '' || trim(strip_tags($hsContent)) !== '')
            <div class="sm_content">
                @if($hsEyebrow !== '')<div class="title">{{ $hsEyebrow }}</div>@endif
                @if($hsTitle !== '')<div class="heading">{{ $hsTitle }}</div>@endif
                @if(trim(strip_tags($hsContent)) !== '')
                    <div class="editor-text">{!! \App\Support\RichText::render($hsContent) !!}</div>
                @endif
            </div>
        @endif
        @if(trim($hsGrid) !== '')
            <div class="serviclist row g-4">{!! $hsGrid !!}</div>
        @endif
        @if($hsBtnTitle !== '' && $hsBtnUrl !== '')
            <div class="btn-wrap center">
                <a class="cj-btn-discover" href="{{ $hsBtnUrl }}" @if(($hsBtn['target'] ?? '') === '_blank') target="_blank" rel="noopener" @endif>{{ $hsBtnTitle }}</a>
            </div>
        @endif
    </div>
</section>
@endif

{!! $tokens['%%CJ_SECTION_HOW_IT_WORKS%%'] ?? '' !!}

@php
    $hp = (array) ($resolved['home_pickup'] ?? []);
    $hpBg = $resolveBannerImageUrl($hp['background_image'] ?? null);
    $hpHighlights = is_array($hp['highlights'] ?? null) ? $hp['highlights'] : [];
    $hpIntroHeading = trim((string) ($hp['section_heading'] ?? ''));
    $hpTitle = trim((string) ($hp['title'] ?? ''));
    $hpContent = trim((string) ($hp['content'] ?? ''));
    $hpFormHeading = trim((string) ($hp['form_heading'] ?? ''));
@endphp
@if($hpIntroHeading !== '')
<section class="section">
    <div class="sm_content">
        <h2 class="heading">{{ $hpIntroHeading }}</h2>
    </div>
</section>
@endif
<section class="pickup section" @if($hpBg) style="background: url({{ $hpBg }}) no-repeat center;" @endif>
    <div class="container">
        <div class="row">
            <div class="col-lg-6">
                @if($hpTitle !== '')<div class="title">{{ $hpTitle }}</div>@endif
                @if($hpContent !== '')
                    <div class="bannertext"><p>{{ $hpContent }}</p></div>
                @endif
                @if(!empty($hpHighlights))
                    <ul class="pickuplist">
                        @foreach($hpHighlights as $hl)
                            @if(filled($hl['text'] ?? $hl['title'] ?? null))
                                <li>{{ $hl['text'] ?? $hl['title'] }}</li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </div>
            <div class="col-lg-6">
                <div class="form_wrap">
                    @if($hpFormHeading !== '')<div class="heading">{{ $hpFormHeading }}</div>@endif
                    @include('theme.components.pickup-form', [
                        'action' => 'pickup',
                        'idPrefix' => 'pickup',
                        'timePickerId' => 'time_picker',
                        'timeInputId' => 'timePicker',
                    ])
                </div>
            </div>
        </div>
    </div>
</section>

@php
    $hpr = (array) ($resolved['home_pricing'] ?? []);
    $hprEyebrow = trim((string) ($hpr['eyebrow'] ?? ''));
    $hprTitle = trim((string) ($hpr['title'] ?? ''));
    $hprGrid = $tokens['%%CJ_HOME_PRICING%%'] ?? '';
@endphp
@if($hprEyebrow !== '' || $hprTitle !== '' || trim($hprGrid) !== '')
<section class="price section">
    <div class="container">
        @if($hprEyebrow !== '' || $hprTitle !== '')
            <div class="sm_content">
                @if($hprEyebrow !== '')<div class="title">{{ $hprEyebrow }}</div>@endif
                @if($hprTitle !== '')<div class="heading">{{ $hprTitle }}</div>@endif
            </div>
        @endif
        @if(trim($hprGrid) !== '')
            <div class="productlist row g-4">{!! $hprGrid !!}</div>
        @endif
    </div>
</section>
@endif

{!! $tokens['%%CJ_SECTION_WHY_CHOOSE_US%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_PARTNERS%%'] ?? '' !!}
{!! $tokens['%%CJ_HOME_DISCOUNT%%'] ?? '' !!}

@php
    $ht = (array) ($resolved['home_testimonials'] ?? []);
    $htEyebrow = trim((string) ($ht['eyebrow'] ?? ''));
    $htTitle = trim((string) ($ht['title'] ?? ''));
    $htContent = (string) ($ht['content'] ?? '');
    $htGrid = $tokens['%%CJ_HOME_TESTIMONIALS%%'] ?? '';
@endphp
@if($htEyebrow !== '' || $htTitle !== '' || trim(strip_tags($htContent)) !== '' || trim($htGrid) !== '')
<section class="testimonial section">
    <div class="container">
        @if($htEyebrow !== '' || $htTitle !== '' || trim(strip_tags($htContent)) !== '')
            <div class="sm_content">
                @if($htEyebrow !== '')<div class="title">{{ $htEyebrow }}</div>@endif
                @if($htTitle !== '')<div class="heading">{{ $htTitle }}</div>@endif
                @if(trim(strip_tags($htContent)) !== '')
                    <div class="editor-text">{!! \App\Support\RichText::render($htContent) !!}</div>
                @endif
            </div>
        @endif
        @if(trim($htGrid) !== '')
            <div class="testimonial_slider owl-carousel">{!! $htGrid !!}</div>
        @endif
    </div>
</section>
@endif

{!! $tokens['%%CJ_HOME_FAQ%%'] ?? '' !!}
@endsection
