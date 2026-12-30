@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
<section class="section mt50 faqPage">
    <div class="container">
        <div class="rj_content_wrap text-center">
            {!! $tokens['%%CJ_FAQ_PAGE_HEADER%%'] ?? '' !!}
        </div>
        <div class="faqList mt-5">
            {!! $tokens['%%CJ_FAQ_LIST%%'] ?? '' !!}
        </div>
    </div>
</section>
@endsection
