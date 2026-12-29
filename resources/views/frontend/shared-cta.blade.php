<section class="cta section">
  <div class="container">
    <div class="stack">
      @if(!empty($data['sections']['cta_eyebrow']))
        <p class="eyebrow">{{ $data['sections']['cta_eyebrow'] }}</p>
      @endif
      <h2>
        @if(!empty($data['sections']['cta_title']))
          {{ $data['sections']['cta_title'] }}
        @else
          Let&rsquo;s make everyday living <em>brighter.</em>
        @endif
      </h2>
      <p>{{ ($data['sections']['cta_content'] ?? null) ?: 'Have a question about accommodation support or cleaning services? We’d love to hear from you.' }}</p>
    </div>
    <div class="actions">
      @php
          $ctaBtn = option_field('cta_button');
          $ctaBtn = is_array($ctaBtn) ? $ctaBtn : [];
          $ctaBtnUrl = $ctaBtn['url'] ?? (option_field('cta_button_url') ?: (($data['sections']['cta_button_url'] ?? null) ?: route('contact', $contactParameters ?? [])));
          $ctaBtnLabel = $ctaBtn['title'] ?? (option_field('cta_button_label') ?: (($data['sections']['cta_button_label'] ?? null) ?: 'Contact Us Today'));
          $ctaBtnTarget = $ctaBtn['target'] ?? '';
      @endphp
      <a class="button bright" href="{{ $ctaBtnUrl }}" @if(!empty($ctaBtnTarget) && $ctaBtnTarget === '_blank') target="_blank" rel="noopener noreferrer" @endif>{{ $ctaBtnLabel }}</a>
      <a class="text-link" href="tel:{{ $data['contact_phone_raw'] ?? '+61402933561' }}">{{ $data['contact_phone'] ?? '0402 933 561' }}</a>
    </div>
  </div>
</section>
