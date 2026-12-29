@extends('frontend.layout')

@section('meta_title', $page?->meta_title ?? 'Frequently Asked Questions | Sayo Bright Future Support')
@section('meta_description', $page?->meta_description ?? 'Answers to common questions regarding our accommodation support and cleaning services in Victoria.')
@section('og_title', $page?->meta_title ?? 'Frequently Asked Questions | Sayo Bright Future Support')
@section('og_description', $page?->meta_description ?? 'Answers to common questions regarding our accommodation support and cleaning services in Victoria.')

@section('content')
@php
    $faqsEyebrow = get_field('faqs_intro_eyebrow', $page) ?: ($data['sections']['faq_eyebrow'] ?? null);
    $faqsIntroDesc = get_field('faqs_intro_description', $page) ?: (($data['sections']['faq_content'] ?? null) ?: 'Find out how to ask about our services, check availability or request a quote.');
    $faqsSidebarHeading = get_field('faqs_sidebar_heading', $page) ?: 'Have another question?';
    $faqsSidebarDesc = get_field('faqs_sidebar_description', $page) ?: 'Tell us what you need and where you’re located.';
    $faqsSidebarBtn = get_field('faqs_sidebar_button', $page);
    $faqsSidebarBtn = is_array($faqsSidebarBtn) ? $faqsSidebarBtn : [];
@endphp

@include('frontend.partials.inner-banner', [
    'crumb' => 'Frequently Asked Questions',
    'title' => ($data['sections']['faq_title'] ?? null) ?: ($page?->title ?: 'Frequently Asked Questions'),
    'eyebrow' => $faqsEyebrow,
    'subtitle' => $faqsIntroDesc,
])

<section class="section">
  <div class="faq-layout wrap">
    <div class="stack">
      <h2>{{ $faqsSidebarHeading }}</h2>
      <p>{{ $faqsSidebarDesc }}</p>
      <a class="button secondary" href="{{ !empty($faqsSidebarBtn['url']) ? $faqsSidebarBtn['url'] : (($data['sections']['faq_button_url'] ?? null) ?: route('contact')) }}" @if(!empty($faqsSidebarBtn['target'])) target="{{ $faqsSidebarBtn['target'] }}" @endif>{{ !empty($faqsSidebarBtn['title']) ? $faqsSidebarBtn['title'] : (($data['sections']['faq_button_label'] ?? null) ?: 'Talk to Our Team') }}</a>
    </div>
    <div class="faq">
      @foreach($faqs as $faq)
        <details name="questions">
          <summary>{{ $faq->question }}</summary>
          <div>{!! \App\Support\RichText::render($faq->answer) !!}</div>
        </details>
      @endforeach
    </div>
  </div>
</section>

@include('frontend.shared-cta')
@endsection
