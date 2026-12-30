@php
    $siteName = $siteName ?? \App\Models\Setting::get('site_name', config('app.name', 'Clean Jean Laundry'));
    $logoPath = \App\Models\Setting::get('website_logo');
    $logoUrl = '';
    if (!empty($logoPath)) {
        if (\Illuminate\Support\Str::endsWith(strtolower($logoPath), '.webp') && !\Illuminate\Support\Str::startsWith($logoPath, ['http://', 'https://'])) {
            $srcFile = public_path(ltrim($logoPath, '/'));
            $cachedPng = public_path('assets/images/email-logo.png');
            if (is_file($srcFile) && function_exists('imagecreatefromwebp')) {
                if (!is_file($cachedPng) || filemtime($srcFile) > filemtime($cachedPng)) {
                    $webpImg = @imagecreatefromwebp($srcFile);
                    if ($webpImg) {
                        $w = imagesx($webpImg);
                        $h = imagesy($webpImg);
                        $canvas = imagecreatetruecolor($w, $h);
                        $whiteBg = imagecolorallocate($canvas, 255, 255, 255);
                        imagefill($canvas, 0, 0, $whiteBg);
                        imagealphablending($canvas, true);
                        imagecopy($canvas, $webpImg, 0, 0, 0, 0, $w, $h);
                        @imagepng($canvas, $cachedPng, 9);
                        imagedestroy($canvas);
                        imagedestroy($webpImg);
                    }
                }
            }
            if (is_file($cachedPng)) {
                $logoUrl = url('assets/images/email-logo.png');
            } elseif (is_file(public_path('assets/images/logo.png'))) {
                $logoUrl = url('assets/images/logo.png');
            }
        }
        if ($logoUrl === '') {
            $logoUrl = \Illuminate\Support\Str::startsWith($logoPath, ['http://', 'https://'])
                ? $logoPath
                : url($logoPath);
        }
    } elseif (is_file(public_path('assets/images/logo.png'))) {
        $logoUrl = url('assets/images/logo.png');
    }

    $companyInfo = (array) (option_field('company_information') ?? []);
    $socialSection = (array) (option_field('social_section') ?? []);
    $socialFollow = (array) ($socialSection['social_follow'] ?? []);

    $contactEmail = trim((string) ($companyInfo['email_address'] ?? ''));
    $tagline = trim((string) ($companyInfo['footer_tagline'] ?? ''));
    $copyright = trim((string) ($companyInfo['footer_copyright'] ?? ''));

    $socialMeta = [
        'facebook' => ['label' => 'Facebook', 'bg' => 'background-color:#1877F2;', 'svg' => '<path fill="#ffffff" d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5Z"/>'],
        'instagram' => ['label' => 'Instagram', 'bg' => 'background-color:#E4405F; background:radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285AEB 90%);', 'svg' => '<path fill="#ffffff" d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069ZM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0Zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324ZM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881Z"/>'],
        'youtube' => ['label' => 'YouTube', 'bg' => 'background-color:#FF0000;', 'svg' => '<path fill="#ffffff" d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814ZM9.545 15.568V8.432L15.818 12l-6.273 3.568Z"/>'],
        'x_twitter' => ['label' => 'X / Twitter', 'bg' => 'background-color:#0F172A;', 'svg' => '<path fill="#ffffff" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231 5.45-6.231Zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77Z"/>'],
        'twitter' => ['label' => 'X / Twitter', 'bg' => 'background-color:#0F172A;', 'svg' => '<path fill="#ffffff" d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231 5.45-6.231Zm-1.161 17.52h1.833L7.084 4.126H5.117L17.083 19.77Z"/>'],
        'linkedin' => ['label' => 'LinkedIn', 'bg' => 'background-color:#0A66C2;', 'svg' => '<path fill="#ffffff" d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14Zm-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75ZM6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68Zm1.39 9.94v-8.37H5.5v8.37h2.77Z"/>'],
        'whatsapp' => ['label' => 'WhatsApp', 'bg' => 'background-color:#25D366;', 'svg' => '<path fill="#ffffff" d="M12.04 2c-5.46 0-9.91 4.45-9.91 9.91 0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2Zm5.8 14.12c-.24.68-1.41 1.3-1.95 1.38-.5.07-1.13.1-1.83-.12-.42-.13-.96-.31-1.66-.61-2.92-1.26-4.82-4.2-4.97-4.4-.14-.19-1.19-1.58-1.19-3.02 0-1.43.75-2.14 1.02-2.43.27-.29.58-.36.78-.36.19 0 .39 0 .56.01.18.01.42-.07.66.5.24.58.83 2.02.9 2.17.07.15.12.32.02.51-.1.19-.15.32-.29.49-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.29.76 1.26 1.64 2.04 1.13 1.01 2.08 1.32 2.38 1.47.29.15.46.12.63-.07.17-.19.73-.85.92-1.14.19-.29.39-.24.66-.14.27.1 1.71.8 2 .95.29.15.49.22.56.34.07.12.07.7-.17 1.38Z"/>'],
        'google_business' => ['label' => 'Google', 'bg' => 'background-color:#4285F4;', 'svg' => '<path fill="#ffffff" d="M21.35 11.1h-9.17v2.73h6.51c-.33 3.81-3.5 5.44-6.5 5.44C8.36 19.27 5 16.25 5 12c0-4.1 3.2-7.27 7.2-7.27 3.09 0 4.9 1.97 4.9 1.97L19 4.72S16.56 2 12.1 2C6.42 2 2.03 6.8 2.03 12c0 5.05 4.13 10 10.22 10 5.35 0 9.25-3.67 9.25-9.09 0-1.15-.15-1.81-.15-1.81Z"/>'],
        'pinterest' => ['label' => 'Pinterest', 'bg' => 'background-color:#E60023;', 'svg' => '<path fill="#ffffff" d="M12 2C6.477 2 2 6.477 2 12c0 4.237 2.636 7.855 6.356 9.312-.088-.791-.167-2.005.035-2.868.181-.78 1.172-4.97 1.172-4.97s-.299-.6-.299-1.486c0-1.39.806-2.428 1.81-2.428.852 0 1.264.64 1.264 1.408 0 .858-.546 2.14-.828 3.33-.236.995.5 1.807 1.48 1.807 1.778 0 3.144-1.874 3.144-4.58 0-2.393-1.72-4.068-4.176-4.068-2.845 0-4.516 2.135-4.516 4.34 0 .859.331 1.781.745 2.281a.3.3 0 0 1 .069.288l-.278 1.133c-.044.183-.145.223-.335.134-1.249-.581-2.03-2.407-2.03-3.874 0-3.154 2.292-6.052 6.608-6.052 3.469 0 6.165 2.473 6.165 5.776 0 3.447-2.173 6.22-5.19 6.22-1.013 0-1.965-.525-2.291-1.148l-.623 2.378c-.226.869-.835 1.958-1.244 2.621.937.29 1.931.446 2.962.446 5.523 0 10-4.477 10-10S17.523 2 12 2Z"/>'],
        'tiktok' => ['label' => 'TikTok', 'bg' => 'background-color:#010101;', 'svg' => '<path fill="#ffffff" d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 0 0-.79-.05A6.34 6.34 0 0 0 3.15 15a6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.34-6.34V8.87a8.16 8.16 0 0 0 4.76 1.52v-3.4a4.85 4.85 0 0 1-1-.3Z"/>'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $emailTitle ?? $siteName }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f3f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f3f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 10px 30px rgba(15,23,42,0.08); border:1px solid #e5e7eb;">
                    {{-- Header --}}
                    <tr>
                        <td align="center" style="background-color:#ffffff; background:linear-gradient(180deg, #ffffff 0%, #f1f5f9 100%); padding:28px 32px; border-bottom:2px solid #e2e8f0;">
                            <a href="{{ url('/') }}" target="_blank" style="text-decoration:none; display:inline-block; color:#0f172a; font-size:22px; font-weight:800; line-height:1.3;">
                                @if($logoUrl !== '')
                                    <img src="{{ $logoUrl }}" alt="{{ $siteName }}" style="max-height:60px; width:auto; display:block; margin:0 auto; border:0; background-color:#ffffff; padding:6px 12px; border-radius:8px; color:#0f172a; font-size:22px; font-weight:800; line-height:1.3; text-decoration:none;">
                                @else
                                    <span style="font-size:24px; font-weight:800; color:#0f172a; letter-spacing:-0.02em; display:inline-block;">{{ $siteName }}</span>
                                @endif
                            </a>
                            @if($tagline !== '')
                                <div style="margin-top:8px; font-size:13px; color:#475569; font-weight:500; line-height:1.4;">{{ $tagline }}</div>
                            @endif
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:32px;">
                            @if(!empty($badgeText))
                                <div style="margin-bottom:14px;">
                                    <span style="display:inline-block; padding:5px 12px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; color:#047857; background-color:#d1fae5; border-radius:999px;">
                                        {{ $badgeText }}
                                    </span>
                                </div>
                            @endif

                            <h1 style="margin:0 0 12px 0; font-size:22px; line-height:1.3; font-weight:700; color:#111827;">
                                {{ $emailHeading ?? $siteName }}
                            </h1>

                            @if(!empty($introText))
                                <p style="margin:0 0 22px 0; font-size:15px; line-height:1.65; color:#4b5563;">
                                    {{ $introText }}
                                </p>
                            @endif

                            @if(!empty($details) && is_array($details))
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:24px;">
                                    @foreach($details as $label => $val)
                                        @if(filled($val))
                                            <tr>
                                                <td style="padding:11px 16px; font-size:13px; font-weight:600; color:#475569; width:38%; border-bottom:1px solid #e2e8f0; vertical-align:top;">
                                                    {{ $label }}
                                                </td>
                                                <td style="padding:11px 16px; font-size:13px; color:#0f172a; border-bottom:1px solid #e2e8f0; word-break:break-word;">
                                                    {!! nl2br(e((string) $val)) !!}
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                </table>
                            @endif

                            @if(!empty($ctaUrl) && !empty($ctaLabel))
                                <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 auto 8px auto;">
                                    <tr>
                                        <td align="center" style="border-radius:10px; background:linear-gradient(135deg, #f59e0b 0%, #d97706 100%);">
                                            <a href="{{ $ctaUrl }}" target="_blank" style="display:inline-block; padding:12px 26px; font-size:14px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">
                                                {{ $ctaLabel }}
                                            </a>
                                        </td>
                                    </tr>
                                </table>
                            @endif
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e5e7eb; padding:22px 32px; text-align:center;">
                            @if(!empty($socialFollow))
                                <div style="margin-bottom:14px;">
                                    @foreach($socialFollow as $soc)
                                        @php
                                            $socUrl = trim((string) ($soc['links'] ?? ''));
                                            $socKey = trim((string) ($soc['icon'] ?? ''));
                                            $meta = $socialMeta[$socKey] ?? [
                                                'label' => ucfirst($socKey ?: 'Link'),
                                                'bg' => 'background-color:#334155;',
                                            ];
                                            $iconMap = [
                                                'facebook' => 'facebook.png',
                                                'instagram' => 'instagram.png',
                                                'youtube' => 'youtube.png',
                                                'x_twitter' => 'x_twitter.png',
                                                'twitter' => 'x_twitter.png',
                                                'linkedin' => 'linkedin.png',
                                                'whatsapp' => 'whatsapp.png',
                                            ];
                                            $iconFile = $iconMap[$socKey] ?? 'link.png';
                                        @endphp
                                        @if($socUrl !== '')
                                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="display:inline-table; vertical-align:middle; margin:4px;">
                                                <tr>
                                                    <td align="center" valign="middle" width="36" height="36" style="width:36px; min-width:36px; height:36px; min-height:36px; padding:0; line-height:0; font-size:0; border-radius:50%; {{ $meta['bg'] }}">
                                                        <a href="{{ $socUrl }}" target="_blank" title="{{ $meta['label'] }}" aria-label="{{ $meta['label'] }}"
                                                           style="display:block; width:36px; height:36px; padding:10px; box-sizing:border-box; line-height:0; text-decoration:none;">
                                                            <img src="{{ url('assets/images/email-social/' . $iconFile) }}" alt="{{ $meta['label'] }}" width="16" height="16" style="display:block; width:16px; height:16px; border:0; margin:0 auto;">
                                                        </a>
                                                    </td>
                                                </tr>
                                            </table>
                                        @endif
                                    @endforeach
                                </div>
                            @endif

                            @if(filter_var($contactEmail, FILTER_VALIDATE_EMAIL))
                                <div style="font-size:13px; color:#334155; margin-bottom:6px;">
                                    Questions? Contact us at
                                    <a href="mailto:{{ $contactEmail }}" style="color:#b45309; font-weight:600; text-decoration:none;">{{ $contactEmail }}</a>
                                </div>
                            @endif

                            <div style="font-size:12px; color:#475569; line-height:1.5;">
                                {{ $copyright !== '' ? $copyright : ('© ' . date('Y') . ' ' . $siteName . '. All rights reserved.') }}
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
