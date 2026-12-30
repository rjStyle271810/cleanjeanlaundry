@extends('theme.layout')

@php
    $areaHeading = trim((string) ($resolved['area_heading'] ?? ''));
    $areaAddress = trim((string) ($resolved['area_address'] ?? ''));
    $areasArchivePage = \App\Models\Page::published()->where('template', 'areas')->first(['title', 'slug']);
@endphp

@section('before_content')
<div class="inner-banner cj-area-banner">
    @if(!empty($areaBannerUrl))
        <img class="cj-area-banner-image" src="{{ $areaBannerUrl }}" alt="{{ $page->title }}">
    @endif
    <div class="bannerwrap">
        <div class="container">
            <div class="bannertext">
                @if(filled($page->title ?? null))
                    <div class="heading">{{ $page->title }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
<nav class="cj-area-breadcrumb" aria-label="Breadcrumbs">
    <div class="container">
        <a href="{{ route('home') }}">Home</a>
        @if($areasArchivePage)
            <span aria-hidden="true"> / </span>
            <a href="{{ url($areasArchivePage->slug) }}">{{ $areasArchivePage->title }}</a>
        @endif
        <span aria-hidden="true"> / </span>
        <span aria-current="page">{{ $page->title }}</span>
    </div>
</nav>
@endsection

@section('content')
<section class="section cj-areas">
    <div class="container">
        <div class="cj-area-details">
            @if(!empty($areaImage))
                <figure class="cj-area-photo">
                    <img src="{{ $areaImage->url }}" alt="{{ $areaImage->alt_text ?: $page->title }}">
                </figure>
            @endif

            @if($areaHeading !== '' || $areaAddress !== '')
                <div class="cj-area-summary">
                    @if($areaHeading !== '')
                        <h1 class="heading">{{ $areaHeading }}</h1>
                    @endif

                    @if($areaAddress !== '')
                        <div class="cj-area-location">
                            <svg class="cj-area-location-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                            <div class="cj-area-location-content">
                                <h2>Location:</h2>
                                <address><a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($areaAddress) }}" target="_blank" rel="noopener noreferrer">{{ $areaAddress }}</a></address>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            @if(filled($page->content ?? null))
                <div class="editor-text cj-area-copy">{!! \App\Support\RichText::render($page->content) !!}</div>
            @endif
        </div>
    </div>
</section>
@endsection
