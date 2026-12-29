<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class FormMailer
{
    /**
     * Send both the admin notification email and the user confirmation email
     * using the branded HTML email template.
     *
     * @param  array<string, mixed>  $details
     */
    public static function sendAdminAndUser(
        string $formType,
        string $formLabel,
        string $userName,
        ?string $userEmail,
        array $details,
        ?string $ipAddress = null
    ): void {
        if (!filled(Setting::get('mail_host'))) {
            return;
        }

        $siteName = trim((string) Setting::get('site_name', config('app.name', 'Clean Jean Laundry')));
        $company = option_field('company_information');
        $adminEmail = trim((string) (
            Setting::get('admin_notification_email')
            ?: Setting::get('contact_email')
            ?: Setting::get('mail_from_address')
            ?: (is_array($company) ? ($company['email_address'] ?? null) : null)
            ?: config('mail.from.address')
        ));

        $cleanName = trim($userName) !== '' ? trim($userName) : 'Customer';
        $validUserEmail = filled($userEmail) && filter_var($userEmail, FILTER_VALIDATE_EMAIL) ? trim((string) $userEmail) : null;

        // 1. Admin Notification Email
        if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            try {
                $adminDetails = $details;
                $adminDetails['Submitted At'] = now()->format('d M Y, h:i A');
                if (filled($ipAddress)) {
                    $adminDetails['IP Address'] = $ipAddress;
                }

                $adminSubject = "New {$formLabel} from {$cleanName} - {$siteName}";
                Mail::send('emails.branded', [
                    'siteName' => $siteName,
                    'emailTitle' => $adminSubject,
                    'badgeText' => "New {$formLabel}",
                    'emailHeading' => "New {$formLabel} Received",
                    'introText' => "A visitor has submitted the {$formLabel} form on {$siteName}.",
                    'details' => $adminDetails,
                    'ctaUrl' => route('admin.inquiries.index'),
                    'ctaLabel' => 'View in Admin',
                ], function ($msg) use ($adminEmail, $adminSubject, $validUserEmail, $cleanName) {
                    $msg->to($adminEmail)->subject($adminSubject);
                    if ($validUserEmail) {
                        $msg->replyTo($validUserEmail, $cleanName);
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('Admin form notification mail failed: ' . $e->getMessage());
            }
        }

        // 2. User Confirmation Email
        if ($validUserEmail) {
            try {
                [$badge, $heading, $intro, $subject] = match ($formType) {
                    'newsletter' => [
                        'Subscribed',
                        "You're Subscribed!",
                        "Hi {$cleanName}, thank you for subscribing to the {$siteName} newsletter. We'll keep you updated with our latest offers and laundry care updates.",
                        "Welcome to {$siteName} Newsletter",
                    ],
                    'comment' => [
                        'Comment Received',
                        'Thanks for Sharing Your Thoughts!',
                        "Hi {$cleanName}, thank you for your comment on {$siteName}. We appreciate your feedback.",
                        "Thank you for your comment - {$siteName}",
                    ],
                    default => [
                        'Confirmation',
                        "We've Received Your Request!",
                        "Hi {$cleanName}, thank you for contacting {$siteName}. We have received your {$formLabel} details below and our team will get back to you shortly.",
                        "Thank you for your {$formLabel} - {$siteName}",
                    ],
                };

                Mail::send('emails.branded', [
                    'siteName' => $siteName,
                    'emailTitle' => $subject,
                    'badgeText' => $badge,
                    'emailHeading' => $heading,
                    'introText' => $intro,
                    'details' => $details,
                    'ctaUrl' => url('/'),
                    'ctaLabel' => 'Visit Website',
                ], function ($msg) use ($validUserEmail, $subject) {
                    $msg->to($validUserEmail)->subject($subject);
                });
            } catch (\Throwable $e) {
                Log::warning('User form confirmation mail failed: ' . $e->getMessage());
            }
        }
    }
}
