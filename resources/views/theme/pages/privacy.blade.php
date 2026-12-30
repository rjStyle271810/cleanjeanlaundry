@extends('theme.layout')

@section('before_content')
@include('theme.components.inner-banner', [
    'bannerStyle' => $bannerStyle,
    'bannerInner' => $bannerInner,
    'crumbs' => [['label' => $page->title]],
])
@endsection

@section('content')
{!! $tokens['%%CJ_PRIVACY_CONTENT%%'] ?? '' !!}
@endsection
