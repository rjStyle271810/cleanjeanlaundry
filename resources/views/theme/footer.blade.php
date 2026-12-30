@php
    $info = (array) ($companyInfo ?? []);
    $socialFollow = (array) ($socialFollow ?? []);
    $newsletter = (array) ($newsletterSection ?? []);
    $newsletterEnabled = !empty($newsletter['enabled']) && (string) $newsletter['enabled'] !== '0';
    $nlTitle = trim((string) ($newsletter['title'] ?? ''));
    $nlDesc = trim((string) ($newsletter['description'] ?? ''));
    $nlBtnLabel = trim((string) ($newsletter['button_label'] ?? '')) ?: 'Subscribe';
    $nlIconId = $newsletter['icon'] ?? null;
    $nlIconMedia = ctype_digit((string) $nlIconId) ? \App\Models\Media::find((int) $nlIconId) : null;
    $nlIconUrl = $nlIconMedia?->url ?? (is_string($nlIconId) && trim($nlIconId) !== '' ? asset(trim($nlIconId)) : null);
    $siteName = \App\Models\Setting::get('site_name', 'Clean Jean Laundry');
    $email = trim((string) ($info['email_address'] ?? ''));
    $phoneNumber = trim((string) ($info['phone_number'] ?? ''));
    $mobileNumber = trim((string) ($info['mobile_number'] ?? ''));
    $phones = array_values(array_filter([$mobileNumber, $phoneNumber], fn ($p) => $p !== ''));
    $tagline = trim((string) ($info['footer_tagline'] ?? ''));
    $intro = trim((string) ($info['footer_intro'] ?? ''));
    $copyright = trim((string) ($info['footer_copyright'] ?? ''));
@endphp
<footer class="main-footer">
    <div class="container">
        <div class="row">
            <div class="{{ $newsletterEnabled ? 'col-lg-8' : 'col-lg-12' }}">
                <div class="ftleft">
                    @if($tagline !== '')
                        <div class="heading w">{{ $tagline }}</div>
                    @endif
                    <div class="ft-grid">
                        <div class="ft_content">
                            <a class="logo" aria-label="{{ $siteName }}" href="{{ route('home') }}">{{ $siteName }}</a>
                            @if($intro !== '')
                                <div class="editor-text w">
                                    <p>{!! nl2br(e($intro)) !!}</p>
                                </div>
                            @endif
                            @if(!empty($phones))
                                <div class="support">
                                    <span class="icon">
                                        <i class="fa-solid fa-headset" aria-hidden="true"></i>
                                    </span>
                                    <div class="phn">
                                        <p>Support center 24/7</p>
                                        <div class="d-flex flex-column">
                                            @foreach($phones as $ph)
                                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $ph) }}">{{ $ph }}</a>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endif
                            @if(filter_var($email, FILTER_VALIDATE_EMAIL))
                                <div class="support">
                                    <span class="icon">
                                        <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                                    </span>
                                    <div class="phn email">
                                        <p>Email</p>
                                        <a href="mailto:{{ $email }}">{{ $email }}</a>
                                    </div>
                                </div>
                            @endif
                        </div>
                        <div class="ftmenu">
                            <div class="fttitle">{{ \App\Models\Menu::byLocation('footer_quick')?->name ?: 'Quick Links' }}</div>
                            <nav class="fnav">
                                {!! $footerQuickHtml !!}
                            </nav>
                        </div>
                        <div class="ftmenu">
                            <div class="fttitle">{{ \App\Models\Menu::byLocation('footer_services')?->name ?: 'Our Services' }}</div>
                            <nav class="fnav">
                                {!! $footerServicesHtml !!}
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
            @if($newsletterEnabled)
            <div class="col-lg-4">
                <div class="newsletter">
                    <section id="newsletterwidget-2" class="widget widget_newsletterwidget">
                        @if($nlTitle !== '')
                            <div class="widget-title subheading">{{ $nlTitle }}</div>
                        @endif
                        @if($nlIconUrl)
                            <figure>
                                <img src="{{ $nlIconUrl }}" alt="{{ $nlTitle ?: 'Newsletter' }}">
                            </figure>
                        @endif
                        @if($nlDesc !== '')
                            {!! nl2br(e($nlDesc)) !!}
                        @endif
                        <div class="tnp tnp-subscription tnp-widget">
                            <form method="post" action="{{ route('clean-jean.form', 'newsletter') }}">
                                @csrf
                                <div class="tnp-field tnp-field-firstname">
                                    <input class="tnp-name" type="text" name="nn" id="tnp-1" value="" placeholder="Your Name">
                                </div>
                                <div class="tnp-field tnp-field-email">
                                    <input class="tnp-email" type="email" name="ne" id="tnp-2" value="" placeholder="Your Email" required>
                                </div>
                                @if(\App\Support\Turnstile::isEnabled())
                                    <div class="tnp-field my-2">
                                        {!! \App\Support\Turnstile::widgetHtml() !!}
                                    </div>
                                @endif
                                <div class="tnp-field tnp-field-button" style="text-align: left">
                                    <input class="tnp-submit" type="submit" value="{{ $nlBtnLabel }}">
                                </div>
                            </form>
                        </div>
                    </section>
                </div>
            </div>
            @endif
        </div>
    </div>
    <div class="copyright">
        <div class="container">
            <div class="cpy d-flex justify-content-between align-items-center">
                @if(!empty($socialFollow))
                    <ul class="social d-flex">
                        @foreach($socialFollow as $soc)
                            @php
                                $socUrl = trim((string) ($soc['links'] ?? ''));
                                $socKey = trim((string) ($soc['icon'] ?? ''));
                                $socIcon = \App\Support\SocialIcon::faClass($socKey);
                                $socLabel = \App\Support\SocialIcon::label($socKey);
                            @endphp
                            @if($socUrl !== '')
                                <li>
                                    <a href="{{ $socUrl }}" class="rj_{{ $socKey }}" aria-label="{{ $socLabel }}" target="_blank" rel="noopener">
                                        <i class="{{ $socIcon }}" aria-hidden="true"></i>
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                @if($copyright !== '')
                    <div class="copyright_wrapper d-flex">
                        <p>{{ $copyright }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</footer>
