<!doctype html>
<html lang="en-AU">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @php
      $seoRecord = $service ?? $page ?? null;
      $defaultTitle = option_field('default_meta_title') ?: 'Accommodation Support & Cleaning in Caroline Springs | Sayo Bright Future Support';
      $defaultDescription = option_field('default_meta_description') ?: 'Sayo Bright Future Support offers practical accommodation support and professional cleaning services from Caroline Springs, Victoria. Call 0402 933 561.';
      $defaultOgImage = option_field('default_og_image');
      $defaultTwitterCard = option_field('default_twitter_card') ?: 'summary_large_image';
      $siteFavicon = !empty($data['site_icon']) ? $data['site_icon'] : null;
      $searchVisible = ($data['search_engine_visibility'] ?? '1') !== '0';
      $pageIndex = $seoRecord?->page_index ?? true;
      $sectionText = fn ($name, $fallback) => html_entity_decode($__env->yieldContent($name, $fallback), ENT_QUOTES | ENT_HTML5, 'UTF-8');
      $seoTitle = $seoRecord?->meta_title ?: $sectionText('meta_title', $defaultTitle);
      $seoDescription = $seoRecord?->meta_description ?: $sectionText('meta_description', $defaultDescription);
      $currentPage = (int) request()->query('page', 1);
      $defaultCanonical = $currentPage > 1 ? url()->current() . '?page=' . $currentPage : url()->current();
      $canonicalUrl = $seoRecord?->canonical_url ?: $sectionText('canonical_url', $defaultCanonical);
      if ($currentPage > 1 && !str_contains($canonicalUrl, 'page=')) {
          $canonicalUrl .= (str_contains($canonicalUrl, '?') ? '&' : '?') . 'page=' . $currentPage;
      }
      $socialTitle = $seoRecord?->og_title ?: ($seoRecord?->meta_title ?: $sectionText('og_title', $seoTitle));
      $socialDescription = $seoRecord?->og_description ?: ($seoRecord?->meta_description ?: $sectionText('og_description', $seoDescription));
      $imageUrl = function (?string $image) {
          if (!$image) {
              return null;
          }
          if (Str::startsWith($image, ['http://', 'https://'])) {
              return $image;
          }

          return preg_match('/^[a-z][a-z0-9+.-]*:/i', $image) || str_starts_with($image, '//') ? null : asset($image);
      };
      $socialImage = $imageUrl($seoRecord?->og_image)
          ?? $imageUrl($service->image ?? null)
          ?? $imageUrl(is_string($defaultOgImage) ? $defaultOgImage : null);
      $faviconUrl = $imageUrl(is_string($siteFavicon) ? $siteFavicon : null);
      $faviconType = $faviconUrl
          ? (Str::endsWith(strtolower($faviconUrl), '.svg')
              ? 'image/svg+xml'
              : (Str::endsWith(strtolower($faviconUrl), '.png')
                  ? 'image/png'
                  : (Str::endsWith(strtolower($faviconUrl), '.webp') ? 'image/webp' : 'image/x-icon')))
          : null;
  @endphp
  <title>{{ $seoTitle }}</title>
  @if(!$searchVisible || !$pageIndex)
    <meta name="robots" content="noindex, nofollow">
  @else
    <meta name="robots" content="index, follow">
  @endif
  <meta name="description" content="{{ $seoDescription }}">
  <link rel="canonical" href="{{ $canonicalUrl }}">

  <meta property="og:type" content="website">
  <meta property="og:locale" content="en_AU">
  <meta property="og:site_name" content="{{ $data['site_name'] ?? 'Sayo Bright Future Support' }}">
  <meta property="og:title" content="{{ $socialTitle }}">
  <meta property="og:description" content="{{ $socialDescription }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  @if($socialImage)
    <meta property="og:image" content="{{ $socialImage }}">
  @endif
  <meta name="twitter:card" content="{{ $seoRecord?->twitter_card ?: $defaultTwitterCard }}">
  <meta name="twitter:title" content="{{ $seoRecord?->twitter_title ?: $socialTitle }}">
  <meta name="twitter:description" content="{{ $seoRecord?->twitter_description ?: $socialDescription }}">
  @if($imageUrl($seoRecord?->twitter_image) ?? $socialImage)
    <meta name="twitter:image" content="{{ $imageUrl($seoRecord?->twitter_image) ?? $socialImage }}">
  @endif
  <meta name="theme-color" content="#ff3f6c">
  
  @if($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}" type="{{ $faviconType }}">
  @endif
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&amp;family=Playfair+Display:ital,wght@1,500&amp;family=Plus+Jakarta+Sans:wght@700;800&amp;display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fontawesome.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/solid.min.css') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fontawesome.min.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/solid.min.css') }}">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/regular.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <link rel="stylesheet" href="{{ asset('assets/frontend/css/styles.css') }}?v={{ filemtime(public_path('assets/frontend/css/styles.css')) }}">
  <style>
    @media (min-width: 1601px) {
      .container { max-width: 1440px; }
    }
  </style>
  
  <script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Organization',
    'name' => $data['site_name'],
    'telephone' => $data['contact_phone_raw'],
    'email' => $data['contact_email'],
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $data['contact_address'], 'addressCountry' => 'AU'],
    'areaServed' => $data['service_area'],
    'identifier' => [
        ['@type' => 'PropertyValue', 'propertyID' => 'ABN', 'value' => $data['abn']],
        ['@type' => 'PropertyValue', 'propertyID' => 'ACN', 'value' => $data['acn']],
    ],
], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
  <script src="{{ asset('assets/frontend/js/sticky-sidebar.min.js') }}" defer></script>
  <script src="{{ asset('assets/frontend/js/script.js') }}?v={{ filemtime(public_path('assets/frontend/js/script.js')) }}" defer></script>
  @stack('styles')
  @php
      $searchConsole = option_field('search_console');
      $headScript = option_field('head_script');
      $bodyScript = option_field('body_script');
      $customCss = option_field('custom_css');
      $customJs = option_field('custom_javascript');
  @endphp
  @if(!empty($searchConsole) && is_string($searchConsole))
    {!! $searchConsole !!}
  @endif
  @if(!empty($headScript) && is_string($headScript))
    {!! $headScript !!}
  @endif
  @if(!empty($customCss) && is_string($customCss))
    <style>{!! $customCss !!}</style>
  @endif
</head>
<body>
@if(!empty($bodyScript) && is_string($bodyScript))
  {!! $bodyScript !!}
@endif
<a class="skip" href="#main">Skip to content</a>

@include('frontend.partials.header')

<main id="main" tabindex="-1">
  @yield('content')
</main>

@include('frontend.partials.footer')
@include('frontend.partials.contact-popup')

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.StickySidebar !== 'function') return;

    const stickyInstances = [];
    let uid = 0;

    function attachSticky(sidebarEl, container) {
        if (!sidebarEl || !container || sidebarEl.dataset.stickyInit === '1') return;
        uid++;
        const cid = container.dataset.stickyContainer || `fe-sticky-${uid}`;
        container.dataset.stickyContainer = cid;
        sidebarEl.dataset.stickyInit = '1';
        sidebarEl.style.alignSelf = 'flex-start';

        if (!sidebarEl.querySelector(':scope > .inner-wrapper-sticky')) {
            const cs = window.getComputedStyle(sidebarEl);
            const inner = document.createElement('div');
            inner.className = 'inner-wrapper-sticky';
            if (cs.display === 'flex' || cs.display === 'grid') {
                inner.style.display = cs.display;
                if (cs.display === 'flex') inner.style.flexDirection = cs.flexDirection || 'column';
                if (cs.gap && cs.gap !== 'normal') inner.style.gap = cs.gap;
            }
            while (sidebarEl.firstChild) {
                inner.appendChild(sidebarEl.firstChild);
            }
            sidebarEl.appendChild(inner);
        }

        const instance = new window.StickySidebar(sidebarEl, {
            containerSelector: `[data-sticky-container="${cid}"]`,
            innerWrapperSelector: '.inner-wrapper-sticky',
            topSpacing: 96,
            bottomSpacing: 24,
            minWidth: 900,
            resizeSensor: true,
        });
        stickyInstances.push(instance);

        if (typeof ResizeObserver === 'function') {
            const ro = new ResizeObserver(() => instance.updateSticky());
            ro.observe(container);
        }
    }

    // 1. Explicit sticky sidebars
    document.querySelectorAll('[data-sticky-sidebar]').forEach((el) => {
        attachSticky(el, el.closest('[data-sticky-container]') || el.parentElement);
    });

    // 2. All 2-column .split sections (image + content)
    document.querySelectorAll('.split').forEach((splitEl) => {
        const children = Array.from(splitEl.children).filter(el => el.offsetParent !== null);
        if (children.length !== 2) return;
        if (children.some(el => el.hasAttribute('data-sticky-sidebar'))) return;

        const [colA, colB] = children;
        // Stick the shorter column alongside the taller column (defaulting to media/figure if equal)
        const aIsMedia = colA.matches('figure, .collage, .media-frame');
        const bIsMedia = colB.matches('figure, .collage, .media-frame');
        let target = colA.offsetHeight <= colB.offsetHeight ? colA : colB;
        if (Math.abs(colA.offsetHeight - colB.offsetHeight) < 40) {
            target = bIsMedia && !aIsMedia ? colB : colA;
        }
        attachSticky(target, splitEl);
    });

    if (stickyInstances.length) {
        const refreshAll = () => stickyInstances.forEach(inst => inst.updateSticky());
        window.addEventListener('load', refreshAll);
    }
});
</script>

@if(!empty($customJs) && is_string($customJs))
<script type="text/javascript">
document.addEventListener('DOMContentLoaded', function() {
{!! $customJs !!}
});
</script>
@endif
</body>
</html>



