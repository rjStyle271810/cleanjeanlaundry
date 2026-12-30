@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
<section class="section blogPage">
    <div class="container">
        <div class="sm_content">
            {!! $tokens['%%CJ_BLOG_PAGE_HEADING%%'] ?? '' !!}
        </div>
        <div class="row rowGap" data-sticky-container>
            <article class="col-lg-8">
                <div class="stickyContent rjStickySidebar">
                    <div class="blogList">{!! $tokens['%%CJ_BLOG_ARCHIVE%%'] ?? '' !!}</div>
                </div>
            </article>
            <aside class="col-lg-4" style="align-self: flex-start;">
                <div class="stickyContent rjSidebar" data-sticky-sidebar>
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
</section>
@endsection
