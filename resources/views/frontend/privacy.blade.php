@extends('frontend.layout')

@section('meta_title', 'Privacy Policy | Sayo Bright Future Support')
@section('meta_description', 'Privacy Policy for Sayo Bright Future Support Pty Ltd in Caroline Springs, Victoria.')
@section('og_title', 'Privacy Policy | Sayo Bright Future Support')
@section('og_description', 'Privacy Policy for Sayo Bright Future Support Pty Ltd in Caroline Springs, Victoria.')

@section('content')
@include('frontend.partials.inner-banner', [
    'crumb' => 'Privacy Policy',
    'title' => $page?->title ?: 'Privacy Policy',
    'subtitle' => $page?->content ?: 'Privacy information for website visitors and people making an enquiry.',
])

<section class="section">
  <div class="container">
    <div class="prose stack">
      <h2>Enquiry details</h2>
      <p>When you contact us, you may choose to share your name, contact details and what you need help with. Share only what is needed for the enquiry. Contact us by phone if you need to discuss sensitive information.</p>
      
      <h2>Website services</h2>
      <p>This site uses Google Fonts. If you follow the map link, you will open Google Maps, where Google’s privacy practices apply.</p>
      
      <h2>Privacy questions</h2>
      <p>For questions about your enquiry or how your information is handled, call <a href="tel:{{ $data['contact_phone_raw'] ?? '+61402933561' }}">{{ $data['contact_phone'] ?? '0402 933 561' }}</a>.</p>
    </div>
  </div>
</section>
@endsection
