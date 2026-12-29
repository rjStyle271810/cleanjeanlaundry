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
        return view('admin.settings.smtp', compact('smtp'));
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
        ]);

        foreach ($validated as $key => $value) {
            if ($key === 'mail_password' && !filled($value)) {
                continue;
            }
            Setting::set($key, $key === 'mail_password' ? encrypt($value) : (string) $value, 'smtp');
        }

        return back()->with('success', 'SMTP configuration saved successfully.');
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

            Mail::raw("This is a test email from {$appName} SMTP Configuration.", function ($msg) use ($request, $appName) {
                $msg->to($request->test_email)->subject("SMTP Test Email - {$appName}");
            });

            return back()->with('success', 'Test email sent to ' . $request->test_email . '.');
        } catch (\Throwable $e) {
            return back()->with('error', SmtpErrorFormatter::format($e));
        }
    }
}

