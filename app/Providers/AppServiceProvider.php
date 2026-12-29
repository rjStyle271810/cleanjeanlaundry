<?php

namespace App\Providers;

use App\Models\Menu;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (file_exists($helper = app_path('helpers.php'))) {
            require_once $helper;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        \Illuminate\Pagination\Paginator::defaultView('vendor.pagination.admin');

        try {
            if (Schema::hasTable('settings')) {
                $smtp = \App\Models\Setting::where('group', 'smtp')->pluck('value', 'key');
                if (!empty($smtp['mail_host'])) {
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
                }
            }
        } catch (\Throwable $e) {
            // Skip if DB not ready
        }

        // Share global ACF options with all views
        View::composer('frontend.*', function ($view) {
            try {
                if (Schema::hasTable('acf_field_values')) {
                    $options = \App\Models\AcfFieldValue::with('field')->where('entity_type', 'option')
                        ->where('entity_id', 0)
                        ->get()
                        ->mapWithKeys(fn ($rec) => [$rec->field_name => $rec->formatted_value])
                        ->all();
                } else {
                    $options = [];
                }
            } catch (\Throwable $e) {
                $options = [];
            }
            $view->with('site_options', $options);
        });

        // Share active navigation menus with all frontend views
        View::composer('frontend.layout', function ($view) {
            try {
                if (Schema::hasTable('menus')) {
                    $headerMenu = Menu::where('location', 'header')
                        ->where('is_active', true)
                        ->with('items')
                        ->first();

                    $footerQuickMenu = Menu::where('location', 'footer_quick')
                        ->where('is_active', true)
                        ->with(['items'])
                        ->first();

                    $footerServicesMenu = Menu::where('location', 'footer_services')
                        ->where('is_active', true)
                        ->with(['items'])
                        ->first();

                    $view->with(compact('headerMenu', 'footerQuickMenu', 'footerServicesMenu'));
                }
            } catch (\Throwable $e) {
                // Fallback gracefully if database is unreachable
            }
        });
    }
}


