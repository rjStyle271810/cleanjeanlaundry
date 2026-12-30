@extends('theme.layout')

@php
    $bannerImgUrl = $resolveBannerImageUrl($page->banner_image ?? null);
    $ap = (array) ($resolved['areas_page'] ?? []);
@endphp

@section('before_content')
<div class="inner-banner cj-area-banner">
    @if($bannerImgUrl)
        <img class="cj-area-banner-image" src="{{ $bannerImgUrl }}" alt="{{ $page->title }}">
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
        <span aria-hidden="true"> / </span>
        <span aria-current="page">{{ $page->title }}</span>
    </div>
</nav>
@endsection

@section('content')
<section class="section cj-areas">
    <div class="container">
        @if(filled($ap['title'] ?? null))
            <h1 class="heading">{{ $ap['title'] }}</h1>
        @endif

        @if(filled($page->content ?? null))
            <div class="editor-text cj-area-intro">{!! \App\Support\RichText::render($page->content) !!}</div>
        @endif

        @if($areas && $areas->count() > 0)
            <div class="cj-area-grid">
                @foreach($areas as $area)
                    <article class="cj-area-card">
                        @if(filled($area->area_image_url ?? null))
                            <a class="cj-area-card-photo" href="{{ $area->area_url }}">
                                <img src="{{ $area->area_image_url }}" alt="{{ $area->area_image_alt ?: $area->title }}" loading="lazy">
                            </a>
                        @endif
                        <div class="cj-area-card-body">
                            <h3 class="areaname"><a href="{{ $area->area_url }}">{{ $area->title }}</a></h3>
                            @if(filled($area->content ?? null))
                                <p>{{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags((string) $area->content), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 195, '...') }}</p>
                            @endif
                            @if(filled($area->area_address ?? null))
                                <address><a class="cj-area-card-address" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($area->area_address) }}" target="_blank" rel="noopener noreferrer">{{ $area->area_address }}</a></address>
                            @endif
                            <a class="cj-btn-start" href="{{ $area->area_url }}" aria-label="View Area: {{ $area->title }}">View Area</a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if($areas->hasPages())
                <nav class="cj-area-pagination" aria-label="Areas pagination">
                    <ul class="page-numbers">
                        @if(!$areas->onFirstPage())
                            <li><a class="prev page-numbers" href="{{ $areas->previousPageUrl() }}" aria-label="Previous page">&laquo;</a></li>
                        @endif
                        @foreach($areas->getUrlRange(1, $areas->lastPage()) as $pageNo => $pageUrl)
                            @if($pageNo === $areas->currentPage())
                                <li><span aria-current="page" class="page-numbers current">{{ $pageNo }}</span></li>
                            @else
                                <li><a class="page-numbers" href="{{ $pageUrl }}">{{ $pageNo }}</a></li>
                            @endif
                        @endforeach
                        @if($areas->hasMorePages())
                            <li><a class="next page-numbers" href="{{ $areas->nextPageUrl() }}" aria-label="Next page">&raquo;</a></li>
                        @endif
                    </ul>
                </nav>
            @endif
        @endif
    </div>
</section>
@endsection
