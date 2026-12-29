@php
    $headerLogo = !empty($data['website_logo']) ? $data['website_logo'] : null;
    $headerCta = option_field('header_cta_button');
    $companyInfo = option_field('company_information');
    $companyInfo = is_array($companyInfo) ? $companyInfo : [];
    $headerPhoneDisplay = $companyInfo['phone_number'] ?? '';
    $headerPhoneRaw = !empty($headerPhoneDisplay)
        ? preg_replace('/[^\d+]/', '', $headerPhoneDisplay)
        : '';
    $headerLogo = is_string($headerLogo) && trim($headerLogo) !== '' ? $headerLogo : null;
    $headerLogoUrl = !empty($headerLogo)
        ? (Str::startsWith($headerLogo, ['http://', 'https://']) ? $headerLogo : asset($headerLogo))
        : null;
@endphp

<header class="site-header">
  <div class="header-row container">
    <a class="brand" href="{{ route('home') }}">
      @if($headerLogoUrl)
        <img src="{{ $headerLogoUrl }}" alt="{{ $data['site_name'] ?? 'Sayo Bright Future Support' }}" style="height: 36px; width: auto;">
      @else
        <span>{{ $data['site_name'] }}</span>
      @endif
    </a>
    <nav class="nav" id="navigation" aria-label="Main navigation">
      @php
          $headerItemsByParent = isset($headerMenu) && $headerMenu->items ? $headerMenu->items->groupBy(fn ($item) => $item->parent_id ?? 0) : collect();
      @endphp
      @if($headerItemsByParent->has(0))
        @foreach($headerItemsByParent->get(0) as $item)
          @continue(!\App\Support\ContentPermalink::isUrlVisible($item->resolved_url))
          @if($headerItemsByParent->has($item->id))
            <details @if(!empty($item->css_class)) class="{{ $item->css_class }}" @endif>
              <summary>{{ $item->title }}</summary>
              <div class="dropdown">
                @if($item->resolved_url !== '#')
                  <a href="{{ $item->resolved_url }}" target="{{ $item->target }}" @if(!empty($item->css_class)) class="{{ $item->css_class }}" @endif>{{ $item->title }}</a>
                @endif
                @include('frontend.menu-branches', ['menuItemsByParent' => $headerItemsByParent, 'parentId' => $item->id, 'depth' => 0, 'isFooter' => false])
              </div>
            </details>
          @else
            <a href="{{ $item->resolved_url }}" target="{{ $item->target }}" @if(!empty($item->css_class)) class="{{ $item->css_class }}" @endif {!! request()->url() == $item->resolved_url ? 'aria-current="page"' : '' !!}>{{ $item->title }}</a>
          @endif
        @endforeach
      @endif
    </nav>
    <div class="header-actions">
      @if(is_array($headerCta) && !empty($headerCta['url']) && !empty($headerCta['title']))
        <a class="button" href="{{ $headerCta['url'] }}" data-enquiry-popup @if(!empty($headerCta['target'])) target="{{ $headerCta['target'] }}"@if($headerCta['target'] === '_blank') rel="noopener noreferrer"@endif @endif>{{ $headerCta['title'] }}</a>
      @endif
      <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="navigation">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
          <path d="M4 7h16M4 12h16M4 17h16"/>
        </svg>
      </button>
    </div>
  </div>
</header>

