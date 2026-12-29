@php
    $headerSection = (array) ($headerSection ?? []);
    $cta = (array) ($headerSection['header_cta_button'] ?? []);
    $ctaLabel = trim((string) ($cta['title'] ?? ''));
    $ctaUrl = trim((string) ($cta['url'] ?? ''));
    $ctaTarget = ($cta['target'] ?? '_self') === '_blank' ? '_blank' : '_self';
@endphp
<header id="masthead" class="main-header has-logo has-title-and-tagline has-menu">
    @if(filled($headerSection['header_announcement_bar'] ?? null))
        <div class="text-center py-1 px-3 small" style="background: var(--primary-color, #2d0b3a); color: #fff;">
            {{ $headerSection['header_announcement_bar'] }}
        </div>
    @endif
    <div class="container">
        <div class="d-flex menu-wrap">
            <!-- ============== site logo ============= -->
            <div class="logo">
                <figure>
                    {!! $logoHtml !!}
                </figure>
            </div>
            <!-- ============== site logo end============= -->
            <!-- =========== site menu ============== -->
            <span class="responsive_btn">
                <span></span>
            </span>
            <nav class="navmenu">
                {!! $headerMenuHtml !!}
            </nav>
            <!-- =========== site menu end============== -->
            @if($ctaLabel !== '')
                <div class="hbtn">
                    @if($ctaUrl === '' || $ctaUrl === '#schedule-popup' || $ctaUrl === '#popup')
                        <span role="button" class="cj-btn-contact popupFormClick">{{ $ctaLabel }}</span>
                    @else
                        <a href="{{ $resolveLink($ctaUrl) }}" class="cj-btn-contact" @if($ctaTarget === '_blank') target="_blank" rel="noopener" @endif>{{ $ctaLabel }}</a>
                    @endif
                </div>
            @endif
        </div>
    </div>
</header>
