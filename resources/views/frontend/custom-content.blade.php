@extends('frontend.layout')
@section('meta_title', $record->title)
@section('content')
@include('frontend.partials.inner-banner', [
    'page' => $record,
    'crumb' => $record->title,
    'eyebrow' => $record->subtitle,
    'title' => $record->title,
    'subtitle' => $record->short_description,
])
<section class="section">
    <div class="container stack">
        @if($record->banner_image || $record->image)
            <img class="cms-public-image" src="{{ asset($record->banner_image ?: $record->image) }}" alt="{{ $record->title }}">
        @endif
        <div>{!! \App\Support\RichText::render($record->content ?? $record->full_description ?? '') !!}</div>
    </div>
</section>
@include('frontend.service-gallery')
@endsection
