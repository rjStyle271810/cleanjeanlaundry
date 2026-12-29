@php
    $siteName = \App\Models\Setting::get('site_name', config('app.name', 'Clean Jean Laundry'));
    $servicesEnabled = \App\Support\ContentPermalink::isModuleEnabled('services');
    $chrome = ['siteName' => $siteName, 'icon' => null, 'headerHtml' => '', 'footerHtml' => ''];
    try {
        $chrome = app(\App\Http\Controllers\CleanJeanController::class)->errorChrome();
    } catch (\Throwable) {
        // Fallback silently to empty chrome if DB is unavailable
    }
    $social = [
        'title' => '404 - Page Not Found | ' . ($chrome['siteName'] ?? $siteName),
        'description' => 'The requested page could not be found.',
        'image' => null,
        'card' => 'summary_large_image',
    ];
@endphp
<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Page Not Found | {{ $chrome['siteName'] ?? $siteName }}</title>
    <meta name="description" content="The requested page could not be found.">
    {!! view('theme.head', [
        'icon' => $chrome['icon'],
        'social' => $social,
        'pageIndex' => false,
        'metaKeywords' => null,
        'canonicalUrl' => null,
    ])->render() !!}
    <style>
        .cj-404-section {
            padding: 72px 16px 88px;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 65%, #fffbeb 100%);
        }
        .cj-404-card {
            max-width: 620px;
            margin: 0 auto;
            text-align: center;
        }
        .cj-404-graphic {
            max-width: 300px;
            width: 100%;
            height: auto;
            margin: 0 auto 22px;
            display: block;
        }
        .cj-404-badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            background: #fef3c7;
            color: #b45309;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .cj-404-title {
            font-size: clamp(1.6rem, 3vw, 2.25rem);
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 12px;
        }
        .cj-404-text {
            font-size: 16px;
            line-height: 1.7;
            color: #475569;
            max-width: 480px;
            margin: 0 auto 28px;
        }
    </style>
</head>
<body class="rj-singular page-template-default page error404">
@if(is_string($cjBodyScript = option_field('body_script')) && trim($cjBodyScript) !== '')
{!! $cjBodyScript !!}
@endif

{!! $chrome['headerHtml'] !!}

<main id="content" class="site-main">
    <section class="cj-404-section">
        <div class="container">
            <div class="cj-404-card">
                <img src="{{ asset('assets/images/404-frontend.svg') }}" alt="404 Page Not Found" class="cj-404-graphic">
                <span class="cj-404-badge">404 &bull; Page Not Found</span>
                <h1 class="cj-404-title">Oops! We couldn't find that page.</h1>
                <p class="cj-404-text">
                    The page you're looking for might have been moved, renamed, or is temporarily unavailable.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="{{ route('home') }}" class="cj-btn-discover">Back to Home</a>
                    @if($servicesEnabled)
                        <a href="{{ route('services.index') }}" class="cj-btn-discover wbtn" style="border: 1px solid #cbd5e1;">Explore Services</a>
                    @endif
                </div>
            </div>
        </div>
    </section>
</main>

{!! $chrome['footerHtml'] !!}
{!! view('theme.foot')->render() !!}
</body>
</html>
