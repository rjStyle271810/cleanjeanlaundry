<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reset Password | Sayo Bright Future CMS</title>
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
            'heroTitle' => 'Set New Password',
            'heroDesc' => 'Choose a strong password with at least 8 characters to keep your Sayo Bright Future account secure.',
        ])

        <div class="figma-form-pane">
            <section class="figma-auth-card" aria-labelledby="reset-title">
                @include('auth._brand-header', ['backUrl' => route('password.request')])

                <div class="figma-mobile-illustration">
                    <img src="{{ asset('assets/admin/images/auth/verify-illustration.svg') }}" alt="Reset password illustration">
                </div>

                <h1 id="reset-title" class="figma-auth-title">Reset Password</h1>
                <p class="figma-auth-subtitle">Create a new password for your account.</p>

                @if ($errors->any())
                    <div class="alert alert-danger figma-alert" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.reset.submit') }}">
                    @csrf
                    <div class="figma-field">
                        <div class="figma-field-box @error('password') is-invalid @enderror">
                            <input class="figma-field-input" type="password" id="password" name="password"
                                autocomplete="new-password" placeholder=" " required autofocus>
                            <label class="figma-field-label" for="password">New Password</label>
                            <span class="figma-password-divider" aria-hidden="true"></span>
                            <button class="password-toggle" type="button" aria-controls="password" aria-label="Show password">
                                <img src="{{ asset('assets/admin/images/auth/eye-off.svg') }}" alt="" width="24" height="24">
                            </button>
                        </div>
                    </div>

                    <div class="figma-field">
                        <div class="figma-field-box">
                            <input class="figma-field-input" type="password" id="password_confirmation" name="password_confirmation"
                                autocomplete="new-password" placeholder=" " required>
                            <label class="figma-field-label" for="password_confirmation">Confirm Password</label>
                            <span class="figma-password-divider" aria-hidden="true"></span>
                            <button class="password-toggle" type="button" aria-controls="password_confirmation" aria-label="Show password">
                                <img src="{{ asset('assets/admin/images/auth/eye-off.svg') }}" alt="" width="24" height="24">
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="figma-submit-btn mt-2">Reset Password</button>
                </form>
            </section>
        </div>
    </main>

    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { window.location.reload(); }
        });
        document.querySelectorAll('.password-toggle').forEach(function (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                var target = document.getElementById(toggleBtn.getAttribute('aria-controls'));
                if (!target) return;
                var show = target.type === 'password';
                target.type = show ? 'text' : 'password';
                toggleBtn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                toggleBtn.style.opacity = show ? '0.65' : '1';
            });
        });
    </script>
</body>
</html>
