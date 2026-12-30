@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [
        ['label' => $blogLabel ?? 'Blog', 'url' => route('blog.index')],
        ['label' => $page->title],
    ],
])
@endsection

@section('content')
<section class="section blog-details">
    <div class="container">
        <div class="blog-details-content">
            <div class="row rowGap" data-sticky-container>
                <article class="col-lg-8">
                    <div class="stickycontent rjStickySidebar"></div>
                    <div class="rj_content_wrap">
                        <div class="rj_content">
                            <h1 class="heading">{{ $page->title }}</h1>
                            {!! $tokens['%%CJ_POST_IMAGE%%'] ?? '' !!}
                            <div class="rj_editor_text">{!! $tokens['%%CJ_POST_CONTENT%%'] ?? '' !!}</div>
                        </div>
                    </div>
                </article>
                <aside class="col-lg-4" style="align-self: flex-start;">
                    <div class="stickycontent rjSidebar" data-sticky-sidebar>
                        <div class="widget shadowBox widget_search">
                            <div class="rj-widget-title">Search</div>
                            <form role="search" method="get" id="searchform" class="search-form" action="{{ route('home') }}">
                                <div>
                                    <label class="screen-reader-text" for="s">Search for:</label>
                                    <input type="search" class="form-control" value="" name="s" id="s" placeholder="Search" autocomplete="off">
                                    <button type="submit" id="searchsubmit" class="no-text-btn" value="Search" aria-label="button">
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</section>
@endsection
