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
        'canonicalUrl' => $canonicalUrl ?? ($page->canonical_url ?? null),
    ])->render() !!}
    <style>
        body.thank-you-page .cj-notice {
            display: none !important;
        }
        .cj-ty-section {
            position: relative;
            padding: 72px 0 88px;
            background: radial-gradient(circle at top right, rgba(253, 150, 30, 0.10), transparent 42%),
                        radial-gradient(circle at bottom left, rgba(255, 199, 0, 0.10), transparent 40%),
                        #f8fafc;
            overflow: hidden;
        }
        .cj-ty-card {
            position: relative;
            background: #ffffff;
            border-radius: 24px;
            padding: 48px 40px 42px;
            border: 1px solid rgba(237, 104, 1, 0.14);
            box-shadow: 0 20px 50px rgba(19, 27, 25, 0.08);
            overflow: hidden;
        }
        .cj-ty-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--primary-gradient, linear-gradient(90deg, #EF6D04 0%, #FD961E 100%));
        }
        .cj-ty-icon-wrap {
            width: 84px;
            height: 84px;
            margin: 0 auto 22px;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(239, 109, 4, 0.12) 0%, rgba(255, 199, 0, 0.18) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 0 10px rgba(239, 109, 4, 0.05);
        }
        .cj-ty-icon-inner {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-gradient, linear-gradient(90deg, #EF6D04 0%, #FD961E 100%));
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 8px 20px rgba(237, 104, 1, 0.28);
        }
        .cj-ty-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 999px;
            background: #fff4eb;
            color: #c25100;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-size: 12px;
            margin-bottom: 14px;
        }
        .cj-ty-heading {
            font-size: clamp(28px, 4vw, 40px);
            font-weight: 800;
            color: #131B19;
            margin-bottom: 12px;
            line-height: 1.2;
        }
        .cj-ty-message {
            font-size: 17px;
            line-height: 1.65;
            color: #475569;
            max-width: 560px;
            margin: 0 auto 28px;
        }
        .cj-ty-message p:last-child {
            margin-bottom: 0;
        }
        .cj-ty-steps {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin: 0 auto 26px;
            text-align: left;
        }
        .cj-ty-step {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 16px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .cj-ty-step-num {
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #fff4eb;
            color: #ed6801;
            font-weight: 800;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid rgba(237, 104, 1, 0.25);
        }
        .cj-ty-step-title {
            font-size: 14px;
            font-weight: 700;
            color: #131B19;
            margin-bottom: 2px;
        }
        .cj-ty-step-desc {
            font-size: 12.5px;
            line-height: 1.45;
            color: #64748b;
            margin: 0;
        }
        .cj-ty-note {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 10px 18px;
            font-size: 13.5px;
            color: #475569;
            margin-bottom: 28px;
        }
        .cj-ty-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 14px;
        }
        .cj-ty-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 48px;
            padding: 12px 28px;
            border-radius: 10px;
            background: var(--primary-gradient, linear-gradient(90deg, #EF6D04 0%, #FD961E 100%));
            color: #ffffff !important;
            font-weight: 700;
            font-size: 15px;
            line-height: 1.2;
            text-decoration: none;
            border: none;
            box-shadow: 0 8px 20px rgba(237, 104, 1, 0.25);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .cj-ty-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(237, 104, 1, 0.34);
            color: #ffffff !important;
        }
        .cj-ty-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 48px;
            padding: 12px 28px;
            border-radius: 10px;
            background: #ffffff;
            color: #131B19 !important;
            font-weight: 700;
            font-size: 15px;
            line-height: 1.2;
            text-decoration: none;
            border: 1.5px solid #cbd5e1;
            transition: border-color 0.2s ease, color 0.2s ease, background-color 0.2s ease, transform 0.2s ease;
        }
        .cj-ty-btn-secondary:hover {
            border-color: #ED6801;
            color: #ED6801 !important;
            background: #fffaf5;
            transform: translateY(-2px);
        }
        @media (max-width: 767.98px) {
            .cj-ty-section {
                padding: 44px 0 56px;
            }
            .cj-ty-card {
                padding: 34px 20px 30px;
                border-radius: 18px;
            }
            .cj-ty-steps {
                grid-template-columns: 1fr;
            }
            .cj-ty-actions {
                flex-direction: column;
            }
            .cj-ty-btn-primary,
            .cj-ty-btn-secondary {
                width: 100%;
            }
        }
    </style>
</head>
<body class="rj-singular page-template-default page thank-you-page">
@if(is_string($cjBodyScript = option_field('body_script')) && trim($cjBodyScript) !== '')
{!! $cjBodyScript !!}
@endif
{!! $headerHtml !!}

<main id="content" class="site-main">
    <section class="cj-ty-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-8 col-lg-9 col-md-11 text-center">
                    <div class="cj-ty-card">
                        @if($thankYouImage)
                            <div class="mb-4">
                                <img src="{{ $thankYouImage->url }}" alt="{{ $thankYouImage->alt_text ?: $thankYouTitle }}" style="max-height:110px;width:auto;">
                            </div>
                        @else
                            <div class="cj-ty-icon-wrap" aria-hidden="true">
                                <div class="cj-ty-icon-inner">
                                    <svg width="30" height="30" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </div>
                            </div>
                        @endif

                        @if(filled($eyebrow))
                            <div class="cj-ty-eyebrow">
                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                <span>{{ $eyebrow }}</span>
                            </div>
                        @endif

                        <h1 class="cj-ty-heading">{{ $thankYouTitle }}</h1>

                        @if(filled(trim(strip_tags((string) $message))))
                            <div class="cj-ty-message">
                                {!! \App\Support\RichText::render((string) $message) !!}
                            </div>
                        @endif

                        <div class="cj-ty-steps">
                            <div class="cj-ty-step">
                                <span class="cj-ty-step-num">1</span>
                                <div>
                                    <div class="cj-ty-step-title">Request Logged</div>
                                    <p class="cj-ty-step-desc">Your details are safely saved with our team.</p>
                                </div>
                            </div>
                            <div class="cj-ty-step">
                                <span class="cj-ty-step-num">2</span>
                                <div>
                                    <div class="cj-ty-step-title">Quick Confirmation</div>
                                    <p class="cj-ty-step-desc">We review your request and reach out shortly.</p>
                                </div>
                            </div>
                            <div class="cj-ty-step">
                                <span class="cj-ty-step-num">3</span>
                                <div>
                                    <div class="cj-ty-step-title">Fresh &amp; Clean Care</div>
                                    <p class="cj-ty-step-desc">Expert laundry &amp; dry cleaning handled with care.</p>
                                </div>
                            </div>
                        </div>

                        @if(filled($note))
                            <div class="cj-ty-note">
                                <i class="fa-solid fa-phone" style="color:#ED6801;" aria-hidden="true"></i>
                                <span>{{ $note }}</span>
                            </div>
                        @endif

                        <div class="cj-ty-actions">
                            @if(filled($btnLabel) && filled($btnUrl))
                                <a href="{{ $btnUrl }}" class="cj-ty-btn-primary" @if(($btnTarget ?? '_self') === '_blank') target="_blank" rel="noopener" @endif>
                                    <i class="fa-solid fa-house" aria-hidden="true"></i>
                                    <span>{{ $btnLabel }}</span>
                                </a>
                            @endif
                            @if(filled($secLabel) && filled($secUrl))
                                <a href="{{ $secUrl }}" class="cj-ty-btn-secondary" @if(($secTarget ?? '_self') === '_blank') target="_blank" rel="noopener" @endif>
                                    <span>{{ $secLabel }}</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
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
