@extends('frontend.layout')

@section('meta_title', $page?->meta_title ?? 'Our Approach | Sayo Bright Future Support')
@section('meta_description', $page?->meta_description ?? 'Discover our person-first approach to support, cleaning, and participant well-being in Caroline Springs, Victoria.')
@section('og_title', $page?->meta_title ?? 'Our Approach | Sayo Bright Future Support')
@section('og_description', $page?->meta_description ?? 'Discover our person-first approach to support, cleaning, and participant well-being in Caroline Springs, Victoria.')

@section('content')
@php
    $introEyebrow = $page?->get_field('approach_intro_eyebrow', $page?->subtitle);
    $introDesc = get_field('approach_intro_description', $page) ?: ($page?->content ?: 'Your needs are our starting point. We listen first, discuss what’s available and make the next steps clear.');
    $detailsHeading = get_field('approach_details_heading', $page) ?: 'Care in every detail.';
    $benefits = get_field('approach_benefits', $page);
    $processHeading = get_field('approach_process_heading', $page) ?: 'From first enquiry to next steps.';
    $steps = get_field('approach_process_steps', $page);
@endphp

@include('frontend.partials.inner-banner', [
    'crumb' => 'Our Approach',
    'title' => $page->title ?? 'Our Approach',
    'eyebrow' => $introEyebrow,
    'subtitle' => $introDesc,
])

<section class="section">
  <div class="split wrap">
    @if(filled($page?->banner_image))
      <div class="benefit-photo">
        <img src="{{ asset($page->banner_image) }}" alt="{{ $page->title ?? 'Our Approach' }}" fetchpriority="high">
      </div>
    @endif
    <div class="stack">
      <h2>{{ $detailsHeading }}</h2>
      <ol class="benefits">
        @if(!empty($benefits) && is_array($benefits))
          @foreach($benefits as $b)
            <li><span><strong>{{ $b['title'] ?? '' }}</strong> {{ $b['description'] ?? '' }}</span></li>
          @endforeach
        @else
          <li><span><strong>Respect and Dignity</strong> Your choices and preferences guide the conversation.</span></li>
          <li><span><strong>Personalised Attention</strong> We ask what matters to you and how you want your space to feel.</span></li>
          <li><span><strong>Comfortable Living</strong> We focus on the practical details that make a space easier to enjoy.</span></li>
          <li><span><strong>Clear Communication</strong> We discuss availability and explain what happens next.</span></li>
        @endif
      </ol>
    </div>
  </div>
</section>

<section class="approach section">
  <div class="container stack">
    <h2>{{ $processHeading }}</h2>
    <ol class="process">
      @if(!empty($steps) && is_array($steps))
        @foreach($steps as $s)
          <li><h3>{{ $s['title'] ?? '' }}</h3><p>{{ $s['description'] ?? '' }}</p></li>
        @endforeach
      @else
        <li><h3>Connect With Us</h3><p>Tell us about your accommodation or cleaning needs.</p></li>
        <li><h3>Discuss Your Requirements</h3><p>We take time to understand what support you are looking for.</p></li>
        <li><h3>Plan the Next Steps</h3><p>Our team explains the available options and how to proceed.</p></li>
      @endif
    </ol>
  </div>
</section>

@include('frontend.shared-cta')
@endsection
