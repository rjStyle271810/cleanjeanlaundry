@php
    $companyInfo = option_field('company_information');
    $companyInfo = is_array($companyInfo) ? $companyInfo : [];

    $footerPhoneDisplay = $companyInfo['phone_number'] ?? '';
    $footerPhoneRaw = !empty($footerPhoneDisplay)
        ? preg_replace('/[^\d+]/', '', $footerPhoneDisplay)
        : '';
    $footerEmail = $companyInfo['email_address'] ?? '';
    $footerAddress = !empty($companyInfo['office_address'])
        ? $companyInfo['office_address']
        : ($companyInfo['address'] ?? '');
    $footerAbn = $companyInfo['abn'] ?? '';
    $footerAcn = $companyInfo['acn'] ?? '';
    $footerTagline = $companyInfo['footer_tagline'] ?? '';
    $footerIntro = $companyInfo['footer_intro'] ?? '';
    $copyrightNotice = $companyInfo['footer_copyright'] ?? '';

    $socialFollow = option_field('social_follow');
    $socialFollow = is_array($socialFollow) ? $socialFollow : [];
@endphp

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        @php
          $footerLogo = !empty($data['website_logo']) && is_string($data['website_logo']) ? $data['website_logo'] : null;
          $footerLogoUrl = $footerLogo ? (Str::startsWith($footerLogo, ['http://', 'https://']) ? $footerLogo : asset($footerLogo)) : null;
        @endphp
        <a class="brand" href="{{ route('home') }}">
          @if($footerLogoUrl)
            <img src="{{ $footerLogoUrl }}" alt="{{ $data['site_name'] }}" style="height: 36px; width: auto;">
          @else
            <span>{{ $data['site_name'] }}</span>
          @endif
        </a>
        <p><strong>{{ $footerTagline }}</strong></p>
        <p>{{ $footerIntro }}</p>
        @if(count($socialFollow) > 0)
          <div class="footer-social" aria-label="Social media links" style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-top: 0.85rem;">
            @foreach($socialFollow as $social)
              @php
                $linkData = $social['links'] ?? null;
                $socialUrl = is_array($linkData) ? ($linkData['url'] ?? '') : (is_string($linkData) ? $linkData : '');
                $socialTitle = is_array($linkData) && !empty($linkData['title']) ? $linkData['title'] : 'Follow us';
                $socialTarget = is_array($linkData) && !empty($linkData['target']) ? $linkData['target'] : '_blank';
                $socialIcon = is_string($social['icon'] ?? null) ? trim($social['icon']) : '';
              @endphp
              @if(!empty($socialUrl))
                <a href="{{ $socialUrl }}"
                   target="{{ $socialTarget }}"
                   @if($socialTarget === '_blank') rel="noopener noreferrer" @endif
                   aria-label="{{ $socialTitle }}"
                   title="{{ $socialTitle }}"
                   style="display: inline-flex; align-items: center; justify-content: center; width: 2.25rem; height: 2.25rem; border-radius: 50%; background: rgba(255, 255, 255, 0.12); color: #fff; text-decoration: none;">
                  @if(!empty($socialIcon) && (preg_match('/\.(svg|png|jpe?g|webp|gif|ico)(\?.*)?$/i', $socialIcon) || str_contains($socialIcon, '/')))
                    <img src="{{ Str::startsWith($socialIcon, ['http://', 'https://']) ? $socialIcon : asset($socialIcon) }}" alt="" width="18" height="18" style="display: block; object-fit: contain;">
                  @elseif(!empty($socialIcon) && str_contains($socialIcon, 'fa-'))
                    <i class="{{ $socialIcon }}" aria-hidden="true"></i>
                  @else
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <circle cx="12" cy="12" r="10"></circle>
                      <line x1="2" y1="12" x2="22" y2="12"></line>
                      <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
                    </svg>
                  @endif
                </a>
              @endif
            @endforeach
          </div>
        @endif
      </div>
      @if(isset($footerQuickMenu) && $footerQuickMenu->items && $footerQuickMenu->items->count())
        <div>
          <strong>{{ $footerQuickMenu->name }}</strong>
          <ul>
            @include('frontend.menu-branches', ['menuItemsByParent' => $footerQuickMenu->items->groupBy(fn ($item) => $item->parent_id ?? 0), 'parentId' => 0, 'depth' => 0, 'isFooter' => true])
          </ul>
        </div>
      @endif
      @if(isset($footerServicesMenu) && $footerServicesMenu->items && $footerServicesMenu->items->count())
        <div>
          <strong>{{ $footerServicesMenu->name }}</strong>
          <ul>
            @include('frontend.menu-branches', ['menuItemsByParent' => $footerServicesMenu->items->groupBy(fn ($item) => $item->parent_id ?? 0), 'parentId' => 0, 'depth' => 0, 'isFooter' => true])
          </ul>
        </div>
      @endif
      @if(!empty($footerAddress) || !empty($footerPhoneDisplay) || !empty($footerEmail))
        <div>
          <strong>Office</strong>
          @if(!empty($footerAddress))<p>{{ $footerAddress }}</p>@endif
          @if(!empty($footerPhoneDisplay))<p><strong>Phone:</strong> <a href="tel:{{ $footerPhoneRaw }}">{{ $footerPhoneDisplay }}</a></p>@endif
          @if(!empty($footerEmail))<p><strong>Email:</strong> <a href="mailto:{{ $footerEmail }}">{{ $footerEmail }}</a></p>@endif
        </div>
      @endif
    </div>
    <div class="footer-bottom">
      <div>
        &copy; {{ date('Y') }} {{ $data['site_name'] }}.
        @if(!empty($footerAbn)) ABN: {{ $footerAbn }}@endif
        @if(!empty($footerAcn)) | ACN: {{ $footerAcn }}@endif
        {{ !empty($copyrightNotice) ? $copyrightNotice : 'All rights reserved.' }}
      </div>
      <div>
      </div>
    </div>
  </div>
</footer>

