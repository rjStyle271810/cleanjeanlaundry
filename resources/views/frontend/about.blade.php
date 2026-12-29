@extends('frontend.layout')

@section('meta_title', $page->meta_title ?? 'About Us | Sayo Bright Future Support')
@section('meta_description', $page->meta_description ?? 'Learn more about Sayo Bright Future Support, our values, our team, and our commitment to caring for participants and spaces in Victoria.')
@section('og_title', $page->meta_title ?? 'About Us | Sayo Bright Future Support')
@section('og_description', $page->meta_description ?? 'Learn more about Sayo Bright Future Support, our values, our team, and our commitment to caring for participants and spaces in Victoria.')

@section('content')
@php
    $introEyebrow = $page?->get_field('about_intro_eyebrow', $page?->subtitle);
    $introDesc = get_field('about_intro_description', $page) ?: ($page?->content ?: 'We’re a Caroline Springs business helping people create comfortable, welcoming spaces through practical accommodation support and professional cleaning.');
    $aboutImg2 = get_field('about_image_2', $page);
    $sectionHeading = get_field('about_section_heading', $page) ?: 'Making everyday living feel easier.';
    $sectionBody = get_field('about_section_body', $page);
    $aboutBtn = get_field('about_button', $page);
    $aboutBtn = is_array($aboutBtn) ? $aboutBtn : [];
    $wwdHeading = get_field('about_services_heading', $page) ?: 'What we do.';
    $wwdDesc = get_field('about_services_description', $page) ?: 'Speak with us about accommodation-related assistance or about cleaning for your space.';
@endphp

@include('frontend.partials.inner-banner', [
    'crumb' => 'About Us',
    'title' => $page->title ?? 'About Us',
    'eyebrow' => $introEyebrow,
    'subtitle' => $introDesc,
])

<section class="section">
  <div class="split wrap">
    @if(filled($page?->banner_image) || filled($aboutImg2))
      <figure class="collage">
        @if(filled($page?->banner_image))
          <img src="{{ asset($page->banner_image) }}" alt="{{ $page->title ?? 'About Us' }}" loading="lazy" decoding="async">
        @endif
        @if(filled($aboutImg2))
          <img src="{{ asset($aboutImg2) }}" alt="{{ $sectionHeading }}" loading="lazy" decoding="async">
        @endif
      </figure>
    @endif
    <div class="stack">
      <h2>{{ $sectionHeading }}</h2>
      @if(!empty($sectionBody))
        <div class="rich-checks">{!! \App\Support\RichText::render($sectionBody) !!}</div>
      @else
        <p>Sayo Bright Future Support is based in Caroline Springs, Victoria. We offer accommodation-related assistance and professional cleaning, with a focus on comfortable spaces, individual preferences and practical everyday needs.</p>
        <p>We start by asking what matters to you. From there, we can discuss the practical details and help you understand the next steps.</p>
        <ul class="checks">
          <li>Respectful Approach</li>
          <li>Individual Needs</li>
          <li>Comfortable Environments</li>
        </ul>
      @endif
      <a class="button secondary" href="{{ !empty($aboutBtn['url']) ? $aboutBtn['url'] : route('approach') }}" @if(!empty($aboutBtn['target'])) target="{{ $aboutBtn['target'] }}" @endif>{{ !empty($aboutBtn['title']) ? $aboutBtn['title'] : 'See Our Approach' }}</a>
    </div>
  </div>
</section>

<section class="approach section">
  <div class="container stack">
    <h2>{{ $wwdHeading }}</h2>
    <p>{{ $wwdDesc }}</p>
    <div class="actions">
      <a class="button" href="{{ route('services.accommodation') }}">Accommodation Support</a>
      <a class="button secondary" href="{{ route('services.cleaning') }}">Cleaning Services</a>
    </div>
  </div>
</section>

@include('frontend.shared-cta')
@endsection
