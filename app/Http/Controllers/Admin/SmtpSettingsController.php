<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\SmtpErrorFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class SmtpSettingsController extends Controller
{
    public function index()
    {
        $smtp = Setting::where('group', 'smtp')->pluck('value', 'key');
        $turnstile = Setting::where('group', 'turnstile')->pluck('value', 'key');
        return view('admin.settings.smtp', compact('smtp', 'turnstile'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'mail_mailer' => 'required|in:smtp,sendmail,log',
            'mail_host' => 'required|string|max:255',
            'mail_port' => 'required|integer|min:1|max:65535',
            'mail_username' => 'required|string|max:255',
            'mail_password' => [Setting::get('mail_password') ? 'nullable' : 'required', 'string', 'max:255'],
            'mail_encryption' => 'required|in:tls,ssl,none',
            'mail_from_address' => 'required|email|max:255',
            'mail_from_name' => 'required|string|max:255',
            'admin_notification_email' => 'nullable|email|max:255',
        ]);

        foreach ($validated as $key => $value) {
            if ($key === 'mail_password' && (!filled($value) || $value === '__SAVED_SECRET__')) {
                continue;
            }
            Setting::set($key, $key === 'mail_password' ? encrypt($value) : trim((string) $value), 'smtp');
        }

        return back()->with('success', 'SMTP configuration saved successfully.');
    }

    public function updateTurnstile(Request $request)
    {
        $enabled = $request->boolean('turnstile_enabled');
        $hasSecret = filled(Setting::get('turnstile_secret_key'));

        $validated = $request->validate([
            'turnstile_site_key' => [$enabled ? 'required' : 'nullable', 'string', 'max:255'],
            'turnstile_secret_key' => [$enabled && !$hasSecret ? 'required' : 'nullable', 'string', 'max:255'],
        ]);

        Setting::set('turnstile_enabled', $enabled ? '1' : '0', 'turnstile');
        Setting::set('turnstile_site_key', trim((string) ($validated['turnstile_site_key'] ?? '')), 'turnstile');

        if (filled($validated['turnstile_secret_key'] ?? null) && $validated['turnstile_secret_key'] !== '__SAVED_SECRET__') {
            Setting::set('turnstile_secret_key', encrypt(trim((string) $validated['turnstile_secret_key'])), 'turnstile');
        }

        return back()->with('success', 'Cloudflare Turnstile settings saved successfully.');
    }

    public function sendTest(Request $request)
    {
        $request->validate(['test_email' => 'required|email|max:255']);
        $smtp = Setting::where('group', 'smtp')->pluck('value', 'key');

        if (empty($smtp['mail_host'])) {
            return back()->with('error', 'Please save your SMTP configuration first.');
        }

        try {
            config([
                'mail.default' => $smtp['mail_mailer'] ?? 'smtp',
                'mail.mailers.smtp.host' => $smtp['mail_host'],
                'mail.mailers.smtp.port' => (int) ($smtp['mail_port'] ?? 587),
                'mail.mailers.smtp.username' => $smtp['mail_username'] ?? null,
                'mail.mailers.smtp.password' => isset($smtp['mail_password']) ? decrypt($smtp['mail_password']) : null,
                'mail.mailers.smtp.scheme' => ($smtp['mail_encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                'mail.from.address' => $smtp['mail_from_address'] ?? config('mail.from.address'),
                'mail.from.name' => $smtp['mail_from_name'] ?? config('mail.from.name'),
            ]);

            $appName = !empty($smtp['mail_from_name'])
                ? $smtp['mail_from_name']
                : Setting::get('site_name', config('app.name'));

            Mail::send('emails.branded', [
                'siteName' => $appName,
                'emailTitle' => "SMTP Test Email - {$appName}",
                'badgeText' => 'SMTP Verified',
                'emailHeading' => 'SMTP Configuration is Working!',
                'introText' => "This is a test email sent from {$appName} to verify your mail server settings.",
                'details' => [
                    'Mail Driver' => strtoupper((string) ($smtp['mail_mailer'] ?? 'smtp')),
                    'SMTP Host' => $smtp['mail_host'] ?? '',
                    'SMTP Port' => $smtp['mail_port'] ?? '587',
                    'Encryption' => strtoupper((string) ($smtp['mail_encryption'] ?? 'tls')),
                    'From Email' => $smtp['mail_from_address'] ?? config('mail.from.address'),
                    'Sent At' => now()->format('d M Y, h:i A'),
                ],
                'ctaUrl' => url('/'),
                'ctaLabel' => 'Visit Website',
            ], function ($msg) use ($request, $appName) {
                $msg->to($request->test_email)->subject("SMTP Test Email - {$appName}");
            });

            return back()->with('success', 'Test email sent to ' . $request->test_email . '.');
        } catch (\Throwable $e) {
            return back()->with('error', SmtpErrorFormatter::format($e));
        }
    }
}

