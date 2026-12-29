@php
    $popupEyebrow = option_field('popup_eyebrow');
    $popupTitle = option_field('popup_title');
    $popupDesc = option_field('popup_description');
    $popupHighlights = option_field('popup_highlights');
    $popupHighlights = is_array($popupHighlights) ? array_filter($popupHighlights, fn ($hl) => filled($hl['title'] ?? null) || filled($hl['description'] ?? null)) : [];
    $popupServices = \App\Models\Service::published()->orderBy('sort_order')->get(['slug', 'title']);
@endphp
<div class="enquiry-popup-backdrop" id="enquiryPopupBackdrop" hidden aria-hidden="true">
  <div class="enquiry-popup-dialog" role="dialog" aria-modal="true" aria-labelledby="enquiryPopupHeading">
    <button type="button" class="enquiry-popup-close" id="enquiryPopupClose" aria-label="Close popup">
      <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="enquiry-popup-grid">
      <aside class="enquiry-popup-sidebar">
        <div class="enquiry-popup-brand">
          @php $popupLogo = option_field('header_logo'); @endphp
          @if(is_string($popupLogo) && filled($popupLogo) && !str_starts_with($popupLogo, 'assets/'))
            <img src="{{ Str::startsWith($popupLogo, ['http://', 'https://']) ? $popupLogo : asset($popupLogo) }}" alt="Sayo Bright Future">
          @else
            <span class="brand-mark" aria-hidden="true">
              <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M4 13h16M7 13a5 5 0 0 1 10 0M12 3v3m-7.1-.1L7 8m12.1-2.1L17 8M6 17h12m-9 4h6"/>
              </svg>
            </span>
          @endif
        </div>
        @if(filled($popupEyebrow))<p class="eyebrow" style="color: var(--lime); margin: 0;">{{ $popupEyebrow }}</p>@endif
        @if(filled($popupTitle))<h3>{{ $popupTitle }}</h3>@endif
        @if(filled($popupDesc))<p>{{ $popupDesc }}</p>@endif
        @if(!empty($popupHighlights))
          <ul class="enquiry-popup-highlights">
            @foreach($popupHighlights as $hl)
              <li>
                <span class="enquiry-popup-hl-icon"><i class="fa-solid fa-check"></i></span>
                <div>
                  @if(filled($hl['title'] ?? null))<strong>{{ $hl['title'] }}</strong>@endif
                  @if(filled($hl['description'] ?? null))<span>{{ $hl['description'] }}</span>@endif
                </div>
              </li>
            @endforeach
          </ul>
        @endif
      </aside>
      <div class="enquiry-popup-body">
        <h2 id="enquiryPopupHeading">Send an Enquiry</h2>
        <p class="enquiry-popup-sub">Fill in your details below and we'll respond promptly.</p>
        <div class="enquiry-popup-alert" id="enquiryPopupAlert" hidden></div>
        <form id="enquiryPopupForm" method="POST" action="{{ route('enquiries.submit') }}" novalidate>
          @csrf
          <div class="enquiry-popup-fields">
            <div class="enquiry-field-group">
              <label for="popup_name">Full Name <span class="req-star">*</span></label>
              <div class="enquiry-input-wrap">
                <i class="fa-solid fa-user"></i>
                <input type="text" id="popup_name" name="name" placeholder="Your full name" data-label="Full name" required>
                <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
              </div>
              <div class="enquiry-field-error" data-error-for="name"></div>
            </div>
            <div class="enquiry-field-group">
              <label for="popup_phone">Phone Number <span class="req-star">*</span></label>
              <div class="enquiry-input-wrap">
                <i class="fa-solid fa-phone"></i>
                <input type="tel" id="popup_phone" name="phone" placeholder="0400 000 000" data-label="Phone number" required>
                <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
              </div>
              <div class="enquiry-field-error" data-error-for="phone"></div>
            </div>
            <div class="enquiry-field-group">
              <label for="popup_email">Email Address <span class="req-star">*</span></label>
              <div class="enquiry-input-wrap">
                <i class="fa-solid fa-envelope"></i>
                <input type="email" id="popup_email" name="email" placeholder="you@example.com" data-label="Email address" required>
                <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
              </div>
              <div class="enquiry-field-error" data-error-for="email"></div>
            </div>
            <div class="enquiry-field-group">
              <label for="popup_service">Service <span class="req-star">*</span></label>
              <div class="enquiry-input-wrap enquiry-select-wrap">
                <i class="fa-solid fa-layer-group"></i>
                <select id="popup_service" name="service" data-label="Service" required>
                  <option value="">Select a service</option>
                  @foreach($popupServices as $svc)
                    <option value="{{ $svc->title }}">{{ $svc->title }}</option>
                  @endforeach
                  <option value="General Enquiry">General Enquiry</option>
                </select>
                <i class="fa-solid fa-chevron-down enquiry-select-arrow" aria-hidden="true"></i>
                <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
              </div>
              <div class="enquiry-field-error" data-error-for="service"></div>
            </div>
            <div class="enquiry-field-group enquiry-field-wide">
              <label for="popup_message">Comment <span class="req-star">*</span></label>
              <div class="enquiry-input-wrap enquiry-textarea-wrap">
                <i class="fa-solid fa-comment-dots"></i>
                <textarea id="popup_message" name="message" rows="3" placeholder="Briefly describe your support or cleaning needs..." data-label="Comment" required></textarea>
                <svg class="enquiry-error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><circle cx="12" cy="16.2" r=".75" fill="currentColor" stroke="none"/></svg>
              </div>
              <div class="enquiry-field-error" data-error-for="message"></div>
            </div>
          </div>
          @if(\App\Support\Turnstile::isEnabled())
            <div class="my-2">
              {!! \App\Support\Turnstile::widgetHtml() !!}
            </div>
          @endif
          <button type="submit" class="enquiry-popup-submit" id="enquiryPopupSubmit">
            <span class="submit-label">Send Enquiry <i class="fa-solid fa-arrow-right ms-1"></i></span>
            <span class="submit-spinner" hidden><i class="fa-solid fa-spinner fa-spin me-1"></i> Sending...</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
