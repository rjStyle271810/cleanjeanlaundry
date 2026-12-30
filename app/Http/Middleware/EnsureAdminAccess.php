<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (!$user->canAccessAdmin()) {
            Auth::logout();
            return redirect()->route('login')->withErrors(['email' => 'Access denied: You do not have administrative privileges.']);
        }

        $routeName = (string) $request->route()?->getName();

        // Superadmin-only modules: Module Management, ACF, Users, SMTP, Auth Settings, Cache Clear
        if (str_starts_with($routeName, 'admin.modules.')
            || str_starts_with($routeName, 'admin.acf.')
            || str_starts_with($routeName, 'admin.users.')
            || str_starts_with($routeName, 'admin.smtp.')
            || str_starts_with($routeName, 'admin.settings.auth')
            || str_starts_with($routeName, 'admin.cache.')) {
            abort_unless($user->isSuperAdmin(), 403);
        }

        $action = match (true) {
            preg_match('/\.(?:force-delete|empty-trash|destroy|restore|bulk-destroy|bulk-restore|bulk-force-delete)$/', $routeName) === 1 => 'delete',
            $request->input('action') === 'delete' || $request->input('action') === 'trash' => 'delete',
            $request->isMethodSafe() && !preg_match('/\.(?:edit|create)$/', $routeName) => 'read',
            default => 'write',
        };

        if (str_starts_with($routeName, 'admin.content.')) {
            $module = (string) $request->route('module');
            $contentAction = match ($request->input('bulk_action')) {
                'trash', 'restore', 'force_delete' => 'delete',
                'publish' => 'publish',
                default => $action,
            };
            abort_unless(\App\Support\ContentPermalink::isModuleEnabled($module), 404);
            abort_unless($user->canPerform($module, $contentAction), 403);
        }

        // Editors cannot create new pages unless explicitly granted via module_permissions
        if (in_array($routeName, ['admin.pages.create', 'admin.pages.store'], true) && $user->role === 'editor' && !$user->canPerform('pages.create', 'write')) {
            abort(403, 'Editors cannot create new pages.');
        }

        $moduleMap = [
            'admin.pages.create' => 'pages.create',
            'admin.pages.store' => 'pages.create',
            'admin.services.categories' => 'services.categories',
            'admin.blog.categories' => 'blog.categories',
            'admin.blog.tags' => 'blog.tags',
            'admin.faqs.categories' => 'faqs.categories',
            'admin.terms.' => 'settings',
            'admin.media.' => 'media',
            'admin.pages.' => 'pages',
            'admin.banners.' => 'banners',
            'admin.blog.' => 'blog',
            'admin.testimonials.' => 'testimonials',
            'admin.services.' => 'services',
            'admin.menus.' => 'menus',
            'admin.faqs.' => 'faqs',
            'admin.inquiries.' => 'inquiries',
            'admin.options.' => 'options',
            'admin.redirects.' => 'redirects',
            'admin.settings.' => 'settings',
            'admin.smtp.' => 'smtp',
        ];

        // Custom Post Types dynamic permission & visibility check
        if (str_starts_with($routeName, 'admin.cpt.')) {
            $ptKey = (string) $request->route('postType');
            if ($ptKey !== '') {
                $cptKey = 'cpt_' . $ptKey;
                if (\App\Models\Setting::get("module_enabled_{$cptKey}", '1') !== '1') {
                    abort(404);
                }
                if (str_starts_with($routeName, 'admin.cpt.taxonomy')) {
                    $taxKey = (string) $request->route('taxonomy');
                    if ($taxKey !== '' && \App\Models\Setting::get("{$cptKey}_tax_{$taxKey}_enabled", '1') !== '1') {
                        abort(404);
                    }
                    if (!$user->canPerform("{$cptKey}.{$taxKey}", $action)) {
                        abort(403, 'You do not have permission to access this taxonomy.');
                    }
                } elseif (!$user->canPerform($cptKey, $action)) {
                    abort(403, 'You do not have permission to access this custom post type.');
                }
            }
        }

        $websiteModuleKeys = ['menus', 'pages', 'banners', 'blog', 'services', 'faqs', 'testimonials', 'inquiries'];
        foreach ($moduleMap as $prefix => $moduleKey) {
            if (str_starts_with($routeName, $prefix)) {
                $baseWebsiteKey = explode('.', $moduleKey, 2)[0];
                if (in_array($baseWebsiteKey, $websiteModuleKeys, true) && !\App\Support\ContentPermalink::isModuleEnabled($baseWebsiteKey)) {
                    abort(404);
                }
                if (!$user->canPerform($moduleKey, $action)) {
                    abort(403, 'You do not have permission to access this module.');
                }
                break;
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');

        return $response;
    }
}



