<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->meta_title ?: $page->title }}</title>
    <meta name="description" content="{{ $page->meta_description ?? '' }}">
    {!! view('theme.head', [
        'icon' => $icon,
        'social' => $social,
        'pageIndex' => $page->page_index ?? true,
        'metaKeywords' => $page->meta_keywords ?? null,
        'canonicalUrl' => $page->canonical_url ?? null,
    ])->render() !!}
</head>
<body class="rj-singular page-template-default page thank-you-page">
{!! $headerHtml !!}

<main id="content" class="site-main">
    <section class="section" style="padding: 90px 0 100px; background: #f8faf9;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8 col-md-10 text-center">
                    <div style="background:#ffffff;border-radius:18px;padding:48px 32px;box-shadow:0 16px 40px rgba(15,23,42,0.07);">
                        @if($thankYouImage)
                            <div class="mb-4">
                                <img src="{{ $thankYouImage->url }}" alt="{{ $thankYouImage->alt_text ?: $thankYouTitle }}" style="max-height:110px;width:auto;">
                            </div>
                        @else
                            <div class="mb-4" style="width:74px;height:74px;margin:0 auto;border-radius:50%;background:#e6f4ea;color:#16563f;display:flex;align-items:center;justify-content:center;">
                                <svg width="36" height="36" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </div>
                        @endif

                        @if(filled($eyebrow))
                            <div class="title mb-2" style="color:#16563f;font-weight:700;text-transform:uppercase;letter-spacing:.08em;font-size:13px;">
                                {{ $eyebrow }}
                            </div>
                        @endif

                        <h1 class="heading mb-3">{{ $thankYouTitle }}</h1>

                        @if(filled($message))
                            <div class="editor-text mb-3" style="font-size:17px;color:#475569;max-width:600px;margin:0 auto;">
                                <p>{{ $message }}</p>
                            </div>
                        @endif

                        @if(filled($note))
                            <p class="small text-muted mb-4">{{ $note }}</p>
                        @endif

                        <div class="d-flex flex-wrap justify-content-center gap-3 mt-4">
                            @if(filled($btnLabel))
                                <a href="{{ $btnUrl }}" class="cj-btn-discover btn btn-primary" style="background:#16563f;border-color:#16563f;padding:12px 28px;border-radius:8px;font-weight:600;color:#fff;text-decoration:none;">
                                    {{ $btnLabel }}
                                </a>
                            @endif
                            @if(filled($secLabel))
                                <a href="{{ $secUrl }}" class="btn btn-outline-secondary" style="padding:12px 28px;border-radius:8px;font-weight:600;text-decoration:none;">
                                    {{ $secLabel }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

{!! $footerHtml !!}
{!! view('theme.foot')->render() !!}
</body>
</html>
