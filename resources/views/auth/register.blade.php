<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign Up | Sayo Bright Future CMS</title>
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
            $adminRegImgRaw = \App\Models\Setting::get('auth_admin_register_image') ?: 'assets/admin/images/auth/signup-illustration.svg';
            $adminRegImg = \Illuminate\Support\Str::startsWith($adminRegImgRaw, ['http://', 'https://']) ? $adminRegImgRaw : asset($adminRegImgRaw);
            $adminRegTitle = \App\Models\Setting::get('auth_admin_register_title') ?: 'Create Your Account';
            $adminRegDesc = \App\Models\Setting::get('auth_admin_register_description') ?: 'Join Sayo Bright Future to collaborate on pages, services, blog articles, and media assets.';
        @endphp
        @include('auth._hero-pane', [
            'illustration' => $adminRegImg,
            'heroTitle' => $adminRegTitle,
            'heroDesc' => $adminRegDesc,
        ])

        <div class="figma-form-pane">
            <section class="figma-auth-card" aria-labelledby="register-title">
                @include('auth._brand-header', ['backUrl' => route('login')])

                <div class="figma-mobile-illustration">
                    <img src="{{ $adminRegImg }}" alt="Sign up illustration">
                </div>

                <h1 id="register-title" class="figma-auth-title">Sign Up</h1>

                @if ($errors->any())
                    <div class="alert alert-danger figma-alert" role="alert">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register.submit') }}">
                    @csrf
                    <div class="figma-field">
                        <div class="figma-field-box @error('first_name') is-invalid @enderror">
                            <input class="figma-field-input" type="text" id="first_name" name="first_name"
                                value="{{ old('first_name') }}" autocomplete="given-name" placeholder=" " required autofocus>
                            <label class="figma-field-label" for="first_name">First Name</label>
                        </div>
                    </div>

                    <div class="figma-field">
                        <div class="figma-field-box @error('last_name') is-invalid @enderror">
                            <input class="figma-field-input" type="text" id="last_name" name="last_name"
                                value="{{ old('last_name') }}" autocomplete="family-name" placeholder=" " required>
                            <label class="figma-field-label" for="last_name">Last Name</label>
                        </div>
                    </div>

                    <div class="figma-field">
                        <div class="figma-field-box @error('email') is-invalid @enderror">
                            <input class="figma-field-input" type="email" id="email" name="email"
                                value="{{ old('email') }}" autocomplete="email" placeholder=" " required>
                            <label class="figma-field-label" for="email">Email ID</label>
                        </div>
                    </div>

                    <div class="figma-field">
                        <div class="figma-field-box @error('password') is-invalid @enderror">
                            <input class="figma-field-input" type="password" id="password" name="password"
                                autocomplete="new-password" placeholder=" " required>
                            <label class="figma-field-label" for="password">Password</label>
                            <span class="figma-password-divider" aria-hidden="true"></span>
                            <button class="password-toggle" type="button" aria-controls="password" aria-label="Show password">
                                <img src="{{ asset('assets/admin/images/auth/eye-off.svg') }}" alt="" width="24" height="24">
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="figma-submit-btn mt-2">Create Account</button>
                </form>

                <div class="figma-auth-footer">
                    Already have an account?
                    <a class="figma-link figma-footer-block-link" href="{{ route('login') }}">Sign In</a>
                </div>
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
