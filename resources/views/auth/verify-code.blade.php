<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verification Code | Sayo Bright Future CMS</title>
    @php $authSiteIcon = \App\Models\Setting::get('site_icon'); @endphp
    @if(!empty($authSiteIcon))
        <link rel="icon" href="{{ \Illuminate\Support\Str::startsWith($authSiteIcon, ['http://', 'https://']) ? $authSiteIcon : asset($authSiteIcon) }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin-login.css') }}?v={{ filemtime(public_path('css/admin-login.css')) }}" rel="stylesheet">
</head>
<body>
    <main class="figma-auth-layout">
        @include('auth._hero-pane', [
            'illustration' => asset('assets/admin/images/auth/verify-illustration.svg'),
            'heroTitle' => 'Two-Step Verification',
            'heroDesc' => 'Enter the 6-digit security code sent to your email address to proceed with resetting your password.',
        ])

        <div class="figma-form-pane">
            <section class="figma-auth-card" aria-labelledby="verify-title">
                @include('auth._brand-header', ['backUrl' => route('password.request')])

                <div class="figma-mobile-illustration">
                    <img src="{{ asset('assets/admin/images/auth/verify-illustration.svg') }}" alt="Verification code illustration">
                </div>

                <div class="figma-otp-timer" id="otp-timer" data-seconds="{{ $remainingSeconds ?? 59 }}">00:{{ str_pad((string) ($remainingSeconds ?? 59), 2, '0', STR_PAD_LEFT) }}</div>

                <h1 id="verify-title" class="figma-auth-title">Verification Code</h1>
                <p class="figma-auth-subtitle">Please confirm the security code received on your registered email.</p>

                @if (session('status'))
                    <div class="alert alert-success figma-alert" role="status">{{ session('status') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger figma-alert" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.verify.submit') }}" id="otp-form">
                    @csrf
                    <input type="hidden" name="code" id="otp-hidden-code" value="{{ old('code') }}">
                    <div class="figma-otp-grid" role="group" aria-label="6-digit verification code">
                        @for ($i = 0; $i < 6; $i++)
                            <input class="figma-otp-box" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                aria-label="Digit {{ $i + 1 }}" data-otp-index="{{ $i }}"
                                value="{{ old('code') ? substr((string) old('code'), $i, 1) : '' }}"
                                @if($i === 0) autofocus @endif>
                        @endfor
                    </div>

                    <button type="submit" class="figma-submit-btn">Confirm</button>
                </form>

                <div class="figma-auth-footer">
                    Did not receive the code?
                    <form method="POST" action="{{ route('password.verify.resend') }}" class="mt-1">
                        @csrf
                        <button type="submit" class="figma-resend-btn" id="resend-btn">Send Again</button>
                    </form>
                </div>
            </section>
        </div>
    </main>

    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { window.location.reload(); }
        });
        (function () {
            var inputs = Array.prototype.slice.call(document.querySelectorAll('.figma-otp-box'));
            var hiddenInput = document.getElementById('otp-hidden-code');
            var timerEl = document.getElementById('otp-timer');
            var resendBtn = document.getElementById('resend-btn');

            function syncCode() {
                hiddenInput.value = inputs.map(function (el) { return el.value.trim(); }).join('');
            }

            inputs.forEach(function (input, idx) {
                input.addEventListener('input', function () {
                    input.value = input.value.replace(/\D/g, '').slice(0, 1);
                    syncCode();
                    if (input.value && idx < inputs.length - 1) {
                        inputs[idx + 1].focus();
                    }
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace' && !input.value && idx > 0) {
                        inputs[idx - 1].focus();
                    }
                });

                input.addEventListener('paste', function (e) {
                    var pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
                    if (!pasted) return;
                    e.preventDefault();
                    pasted.split('').forEach(function (ch, pos) {
                        if (inputs[pos]) inputs[pos].value = ch;
                    });
                    syncCode();
                    var nextIndex = Math.min(pasted.length, inputs.length - 1);
                    inputs[nextIndex].focus();
                });
            });

            document.getElementById('otp-form').addEventListener('submit', syncCode);

            var remaining = parseInt(timerEl.getAttribute('data-seconds') || '59', 10);
            function renderTimer() {
                var mins = String(Math.floor(remaining / 60)).padStart(2, '0');
                var secs = String(remaining % 60).padStart(2, '0');
                timerEl.textContent = mins + ':' + secs;
                resendBtn.disabled = remaining > 0;
            }
            renderTimer();
            var interval = setInterval(function () {
                if (remaining <= 0) {
                    clearInterval(interval);
                    return;
                }
                remaining -= 1;
                renderTimer();
            }, 1000);
        })();
    </script>
</body>
</html>
