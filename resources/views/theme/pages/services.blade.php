@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
<section class="service section">
    <div class="container">
        {!! $tokens['%%CJ_SERVICES_PAGE_HEADER%%'] ?? '' !!}
        <div class="serviclist row g-4">{!! $tokens['%%CJ_SERVICE_ARCHIVE%%'] ?? '' !!}</div>
    </div>
</section>
{!! $tokens['%%CJ_SECTION_CTA%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_HOW_IT_WORKS%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_WHY_CHOOSE_US%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_PARTNERS%%'] ?? '' !!}
@endsection
