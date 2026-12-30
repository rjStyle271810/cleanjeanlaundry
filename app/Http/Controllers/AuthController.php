<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use App\Support\SmtpErrorFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return $this->noCacheView('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required'],
        ]);

        $loginInput = trim($credentials['email']);
        $remember = $request->boolean('remember');

        $user = User::where('email', $loginInput)
            ->orWhere('username', $loginInput)
            ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            if ($user->status !== 'active') {
                return back()->withErrors(['email' => 'Your account is deactivated. Please contact an administrator.'])->onlyInput('email');
            }

            if (!$user->canAccessAdmin()) {
                return back()->withErrors(['email' => 'Access denied: Customer/user accounts cannot log into the admin panel.'])->onlyInput('email');
            }

            Auth::guard('web')->login($user, $remember);
            $user->update(['last_login_at' => now()]);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'))->with('success', 'Welcome back, ' . $user->name . '!');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check() && Auth::user()->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return $this->noCacheView('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'first_name' => ['required_without:name', 'nullable', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'name' => ['required_without:first_name', 'nullable', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:80', 'regex:/^[a-zA-Z0-9_.-]+$/', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $firstName = trim((string) ($validated['first_name'] ?? ''));
        $lastName = trim((string) ($validated['last_name'] ?? ''));
        $fullName = trim((string) ($validated['name'] ?? ($firstName . ' ' . $lastName)));
        $username = !empty($validated['username'])
            ? strtolower(trim($validated['username']))
            : User::generateUniqueUsername(\Illuminate\Support\Str::before($validated['email'], '@') ?: $fullName);

        $user = User::create([
            'name' => $fullName,
            'first_name' => $firstName ?: null,
            'last_name' => $lastName ?: null,
            'display_name' => $fullName,
            'username' => $username,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'editor',
            'status' => 'inactive',
            'last_login_at' => now(),
        ]);

        return redirect()->route('login')->with('success', 'Account registered. A superadmin must activate it before you can sign in.');
    }

    public function showForgotPassword()
    {
        if (Auth::check() && Auth::user()->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return $this->noCacheView('auth.forgot-password');
    }

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if ($user && $user->status === 'active') {
            $mailError = $this->dispatchVerificationCode($email);
            if ($mailError !== null) {
                \Illuminate\Support\Facades\Log::warning('Password reset email failed', ['error' => $mailError]);
            }
        }

        $request->session()->put([
            'password_reset_email' => $email,
            'password_reset_verified' => false,
            'password_reset_sent_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('password.verify')
            ->with('status', 'If your account is registered, a 6-digit verification code has been sent to your email.');
    }

    public function showVerifyCode(Request $request)
    {
        if (Auth::check() && Auth::user()->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if (!$request->session()->has('password_reset_email')) {
            return redirect()->route('password.request');
        }

        $sentAt = (int) $request->session()->get('password_reset_sent_at', 0);
        $elapsed = max(0, now()->timestamp - $sentAt);
        $remainingSeconds = max(0, 59 - $elapsed);

        return $this->noCacheView('auth.verify-code', compact('remainingSeconds'));
    }

    public function verifyCode(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        if (!$email) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        $attemptKey = 'password_reset_attempts:' . sha1(strtolower($email));

        if (!$record || Carbon::parse($record->created_at)->addMinutes(10)->isPast() || !Hash::check($validated['code'], $record->token)) {
            $attempts = (int) Cache::get($attemptKey, 0) + 1;
            Cache::put($attemptKey, $attempts, now()->addMinutes(10));

            if ($attempts >= 5) {
                DB::table('password_reset_tokens')->where('email', $email)->delete();
                Cache::forget($attemptKey);
                $request->session()->forget(['password_reset_email', 'password_reset_verified', 'password_reset_sent_at']);

                return redirect()
                    ->route('password.request')
                    ->withErrors(['email' => 'Too many invalid verification attempts. Please request a new code.']);
            }

            return back()->withErrors(['code' => 'Invalid or expired verification code.']);
        }

        Cache::forget($attemptKey);
        $request->session()->put('password_reset_verified', true);

        return redirect()->route('password.reset');
    }

    public function resendCode(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        if (!$email) {
            return redirect()->route('password.request');
        }

        $user = User::where('email', $email)->first();
        if ($user && $user->status === 'active') {
            $mailError = $this->dispatchVerificationCode($email);
            if ($mailError !== null) {
                return back()->withErrors(['code' => $mailError]);
            }
        }

        Cache::forget('password_reset_attempts:' . sha1(strtolower($email)));
        $request->session()->put('password_reset_sent_at', now()->timestamp);

        return redirect()
            ->route('password.verify')
            ->with('status', 'A new 6-digit verification code has been sent to your email.');
    }

    public function showResetPassword(Request $request)
    {
        if (Auth::check() && Auth::user()->canAccessAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        if (!$request->session()->get('password_reset_email') || !$request->session()->get('password_reset_verified')) {
            return redirect()->route('password.request');
        }

        return $this->noCacheView('auth.reset-password');
    }

    public function resetPassword(Request $request)
    {
        $email = $request->session()->get('password_reset_email');
        if (!$email || !$request->session()->get('password_reset_verified')) {
            return redirect()->route('password.request');
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', $email)->first();
        if ($user) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        DB::table('password_reset_tokens')->where('email', $email)->delete();
        $request->session()->forget(['password_reset_email', 'password_reset_verified', 'password_reset_sent_at']);

        return redirect()->route('login')->with('status', 'Your password has been reset successfully. Please sign in.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'You have been logged out successfully.');
    }

    protected function noCacheView(string $view, array $data = [])
    {
        return response()
            ->view($view, $data)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
    }

    protected function dispatchVerificationCode(string $email): ?string
    {
        $smtp = Setting::where('group', 'smtp')->pluck('value', 'key');
        $mailer = $smtp['mail_mailer'] ?? config('mail.default', 'smtp');

        if (!app()->environment('testing') && $mailer === 'smtp') {
            if (empty($smtp['mail_host']) || empty($smtp['mail_port']) || empty($smtp['mail_username']) || empty($smtp['mail_password']) || empty($smtp['mail_from_address'])) {
                return 'SMTP configuration is missing or incomplete. Please configure SMTP settings first.';
            }

            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $smtp['mail_host'],
                'mail.mailers.smtp.port' => (int) $smtp['mail_port'],
                'mail.mailers.smtp.username' => $smtp['mail_username'],
                'mail.mailers.smtp.password' => decrypt($smtp['mail_password']),
                'mail.mailers.smtp.scheme' => ($smtp['mail_encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                'mail.from.address' => $smtp['mail_from_address'],
                'mail.from.name' => $smtp['mail_from_name'] ?? config('mail.from.name'),
            ]);
        }

        $appName = !empty($smtp['mail_from_name'])
            ? $smtp['mail_from_name']
            : Setting::get('site_name', config('app.name'));

        $code = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($code), 'created_at' => now()]
        );

        try {
            Mail::raw(
                "Your {$appName} verification code is: {$code}\n\nThis code will expire in 10 minutes.",
                static function ($message) use ($email, $appName): void {
                    $message->to($email)->subject("Your Verification Code - {$appName}");
                }
            );
        } catch (\Throwable $e) {
            return SmtpErrorFormatter::format($e);
        }

        return null;
    }
}



