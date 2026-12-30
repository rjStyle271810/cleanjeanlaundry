@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
{!! $tokens['%%CJ_ABOUT_INTRO%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_COUNTER%%'] ?? '' !!}
{!! $tokens['%%CJ_ABOUT_VALUES%%'] ?? '' !!}
{!! $tokens['%%CJ_ABOUT_FEATURES%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_WHY_CHOOSE_US%%'] ?? '' !!}
{!! $tokens['%%CJ_SECTION_CTA%%'] ?? '' !!}
@endsection
