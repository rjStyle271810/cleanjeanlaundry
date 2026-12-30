<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $metaTitle ?? ($page->title ?? 'Clean Jean Laundry') }}</title>
    @if(filled($metaDescription ?? null))
        <meta name="description" content="{{ $metaDescription }}">
    @endif
    {!! $headHtml ?? '' !!}
    @stack('styles')
</head>
<body class="{{ $bodyClass ?? '' }}">
@if(is_string($cjBodyScript = option_field('body_script')) && trim($cjBodyScript) !== '')
    {!! $cjBodyScript !!}
@endif
@if($turnstileErr = session('errors')?->first('cf-turnstile-response'))
    <div class="alert alert-danger text-center m-0 rounded-0" role="alert">{{ $turnstileErr }}</div>
@endif
<div class="bodyOverlay"></div>
<div class="responsive_nav"></div>
<div id="page" class="site">
    {!! $headerHtml ?? '' !!}

    @yield('before_content')

    <div id="content" class="site-content">
        <div id="primary" class="content-area">
            <main id="main" class="site-main">
                @yield('content')
            </main>
        </div>
    </div>

    {!! $footerHtml ?? '' !!}

    <div class="rj_popupForm">
        <div class="rj_popupForm-content">
            <i class="fa-solid fa-xmark close-icon close-button" aria-hidden="true"></i>
            <div class="form_wrap">
                @include('theme.components.pickup-form', [
                    'action' => 'schedule',
                    'idPrefix' => 'schedule',
                    'timePickerId' => 'popup_time_picker',
                    'timeInputId' => 'popupTimePicker',
                ])
            </div>
        </div>
    </div>

    <span role="button" class="scrollup rjBubble" aria-label="Scroll Up">
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </span>
</div>
{!! $footHtml ?? '' !!}
@if(\App\Support\Turnstile::isEnabled())
    {!! \App\Support\Turnstile::scriptTag() !!}
@endif
@stack('scripts')
</body>
</html>
