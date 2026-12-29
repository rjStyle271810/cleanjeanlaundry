<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Forgot Password | Sayo Bright Future CMS</title>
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
        @php
            $adminForgotImgRaw = \App\Models\Setting::get('auth_admin_forgot_image') ?: 'assets/admin/images/auth/verify-illustration.svg';
            $adminForgotImg = \Illuminate\Support\Str::startsWith($adminForgotImgRaw, ['http://', 'https://']) ? $adminForgotImgRaw : asset($adminForgotImgRaw);
            $adminForgotTitle = \App\Models\Setting::get('auth_admin_forgot_title') ?: 'Recover Your Access';
            $adminForgotDesc = \App\Models\Setting::get('auth_admin_forgot_description') ?: 'Enter your registered email address and we will send a 6-digit security code to verify your identity.';
        @endphp
        @include('auth._hero-pane', [
            'illustration' => $adminForgotImg,
            'heroTitle' => $adminForgotTitle,
            'heroDesc' => $adminForgotDesc,
        ])

        <div class="figma-form-pane">
            <section class="figma-auth-card" aria-labelledby="forgot-title">
                @include('auth._brand-header', ['backUrl' => route('login')])

                <div class="figma-mobile-illustration">
                    <img src="{{ $adminForgotImg }}" alt="Forgot password illustration">
                </div>

                <h1 id="forgot-title" class="figma-auth-title">Forgot Password?</h1>
                <p class="figma-auth-subtitle">Enter your registered email address and we will send you a 6-digit verification code.</p>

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

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="figma-field">
                        <div class="figma-field-box @error('email') is-invalid @enderror">
                            <input class="figma-field-input" type="email" id="email" name="email"
                                value="{{ old('email') }}" autocomplete="email" placeholder=" " required autofocus>
                            <label class="figma-field-label" for="email">Email ID</label>
                        </div>
                    </div>

                    <button type="submit" class="figma-submit-btn mt-2">Send Verification Code</button>
                </form>

                <div class="figma-auth-footer">
                    Remember your password?
                    <a class="figma-link figma-footer-block-link" href="{{ route('login') }}">Sign In</a>
                </div>
            </section>
        </div>
    </main>
    <script>
        window.addEventListener('pageshow', function (event) {
            if (event.persisted) { window.location.reload(); }
        });
    </script>
</body>
</html>
