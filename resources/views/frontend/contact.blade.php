@extends('frontend.layout')

@section('meta_title', 'Contact Us | Sayo Bright Future Support')
@section('meta_description', 'Reach out to Sayo Bright Future Support in Caroline Springs, Victoria for enquiries and service bookings.')
@section('og_title', 'Contact Us | Sayo Bright Future Support')
@section('og_description', 'Reach out to Sayo Bright Future Support in Caroline Springs, Victoria for enquiries and service bookings.')

@section('content')
@php
    $contactEyebrow = get_field('contact_intro_eyebrow', $page) ?: $page?->subtitle;
    $contactIntroDesc = get_field('contact_intro_description', $page) ?: $page?->content;
    $contactTalkHeading = get_field('contact_talk_heading', $page) ?: 'Let’s talk.';
    $contactTalkDesc = get_field('contact_talk_description', $page) ?: 'Call to discuss accommodation support, cleaning services or availability in your area.';
    $contactFormHeading = get_field('contact_form_heading', $page) ?: 'Prepare an enquiry.';
    $contactFormNote = get_field('contact_form_note', $page) ?: 'Submit your enquiry online below or call us directly. We review every submission promptly.';
@endphp
@include('frontend.partials.inner-banner', [
    'crumb' => 'Contact Us',
    'title' => $page?->title ?: 'Contact Us',
    'eyebrow' => $contactEyebrow,
    'subtitle' => $contactIntroDesc ?: 'Tell us what you need, where you’re located and any timing preferences so we can discuss the options.',
])

<section class="section">
  <div class="split contact-layout wrap">
    <div class="stack">
      <h2>{{ $contactTalkHeading }}</h2>
      <p>{{ $contactTalkDesc }}</p>
      <a class="button" href="tel:{{ $data['contact_phone_raw'] ?? '+61402933561' }}">Call {{ $data['contact_phone'] ?? '0402 933 561' }}</a>
      
      <div class="location-card">
        <address>
          <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 10c0 5-7 10-7 10s-7-5-7-10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.3"/></svg>
          <strong>{{ $data['contact_address'] }}</strong>
          <a href="{{ 'https://www.google.com/maps/search/?'.http_build_query(['api' => 1, 'query' => $data['contact_address']]) }}" target="_blank" rel="noopener">View area on map</a>
        </address>
      </div>
    </div>

    <!-- Enquiry Form -->
    <form class="contact-panel stack" id="enquiry-form" method="post" action="{{ route('enquiries.submit') }}" data-endpoint="{{ route('api.enquiries.submit') }}" aria-labelledby="enquiry-title" novalidate>
      @csrf

      <h2 id="enquiry-title">{{ $contactFormHeading }}</h2>
      
      @if(session('success'))
        <div style="padding: 1rem; background: var(--sage); border: 1px solid var(--ink); border-radius: 0.5rem; color: var(--ink); font-weight: 700;">
          {{ session('success') }}
        </div>
      @endif

      @if($errors->any())
        <div style="padding: 1rem; background: #fee2e2; border: 1px solid #ef4444; border-radius: 0.5rem; color: #991b1b; font-size: 0.9rem;">
          <ul style="margin: 0; padding-left: 1.25rem;">
            @foreach($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <p class="form-note" id="form-note">Submit your enquiry online below or call us directly. We review every submission promptly.</p>
      
      <div class="enquiry-popup-fields">
        <div class="enquiry-field-group">
          <label for="name">Name <span class="req-star">*</span></label>
          <div class="enquiry-input-wrap @error('name') has-error @enderror">
            <i class="fa-solid fa-user"></i>
            <input id="name" name="name" autocomplete="name" required maxlength="100" value="{{ old('name') }}" placeholder="Your full name" data-label="Name" class="@error('name') is-invalid @enderror">
            <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
          </div>
          <div class="enquiry-field-error" data-error-for="name">@error('name'){{ $message }}@enderror</div>
        </div>
        
        <div class="enquiry-field-group">
          <label for="email">Email <span class="req-star">*</span></label>
          <div class="enquiry-input-wrap @error('email') has-error @enderror">
            <i class="fa-solid fa-envelope"></i>
            <input id="email" name="email" type="email" autocomplete="email" required maxlength="254" value="{{ old('email') }}" placeholder="you@example.com" data-label="Email" class="@error('email') is-invalid @enderror">
            <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
          </div>
          <div class="enquiry-field-error" data-error-for="email">@error('email'){{ $message }}@enderror</div>
        </div>
        
        <div class="enquiry-field-group">
          <label for="phone">Phone</label>
          <div class="enquiry-input-wrap @error('phone') has-error @enderror">
            <i class="fa-solid fa-phone"></i>
            <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="35" value="{{ old('phone') }}" placeholder="0400 000 000" data-label="Phone" class="@error('phone') is-invalid @enderror">
            <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
          </div>
          <div class="enquiry-field-error" data-error-for="phone">@error('phone'){{ $message }}@enderror</div>
        </div>
        
        <div class="enquiry-field-group">
          <label for="service">Service <span class="req-star">*</span></label>
          <div class="enquiry-input-wrap enquiry-select-wrap @error('service') has-error @enderror">
            <i class="fa-solid fa-layer-group"></i>
            <select id="service" name="service" data-label="Service" required class="@error('service') is-invalid @enderror">
              <option value="">Select a service</option>
              <option value="accommodation" {{ (old('service') === 'accommodation' || request('service') === 'accommodation') ? 'selected' : '' }}>Accommodation Support</option>
              <option value="cleaning" {{ (old('service') === 'cleaning' || request('service') === 'cleaning') ? 'selected' : '' }}>Cleaning Services</option>
              <option value="general" {{ (old('service') === 'general' || request('service') === 'general') ? 'selected' : '' }}>General Enquiry</option>
            </select>
            <i class="fa-solid fa-chevron-down enquiry-select-arrow" aria-hidden="true"></i>
            <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
          </div>
          <div class="enquiry-field-error" data-error-for="service">@error('service'){{ $message }}@enderror</div>
        </div>
        
        <div class="enquiry-field-group enquiry-field-wide">
          <label for="message">Message <span class="req-star">*</span></label>
          <div class="enquiry-input-wrap enquiry-textarea-wrap @error('message') has-error @enderror">
            <i class="fa-solid fa-comment-dots"></i>
            <textarea id="message" name="message" required maxlength="2000" aria-describedby="message-help" placeholder="Briefly describe your support or cleaning needs..." data-label="Message" class="@error('message') is-invalid @enderror">{{ old('message') }}</textarea>
            <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
          </div>
          <div class="enquiry-field-error" data-error-for="message">@error('message'){{ $message }}@enderror</div>
        </div>
      </div>
      
      <p class="form-note" id="message-help">Include your suburb and preferred timing. Keep health and other sensitive details out of this form.</p>
      <p class="form-note"><a href="{{ route('privacy') }}">Privacy Policy</a></p>
      
      @if(\App\Support\Turnstile::isEnabled())
        <div class="my-2">
          {!! \App\Support\Turnstile::widgetHtml() !!}
        </div>
      @endif

      <div>
        <button class="button" type="submit">Send Enquiry</button>
      </div>
      <p class="form-status" id="form-status" role="status"></p>
    </form>
  </div>
</section>
@endsection
