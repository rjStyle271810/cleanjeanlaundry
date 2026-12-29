<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'first_name',
        'last_name',
        'display_name',
        'job_title',
        'email',
        'password',
        'role',
        'module_permissions',
        'status',
        'phone',
        'website',
        'country',
        'address',
        'bio',
        'avatar',
        'theme_preference',
        'display_mode',
        'custom_admin_colors',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'notify_inquiries' => 'boolean',
            'custom_admin_colors' => 'array',
            'module_permissions' => 'array',
        ];
    }

    public const AVAILABLE_MODULES = [
        'dashboard' => 'Dashboard',
        'media' => 'Media Library',
        'pages' => 'Pages',
        'banners' => 'Banners',
        'blog' => 'Blog',
        'testimonials' => 'Testimonials',
        'services' => 'Services',
        'menus' => 'Navigation Menus',
        'faqs' => 'FAQs',
        'inquiries' => 'Leads / Inquiries',
        'settings' => 'Settings',
    ];

    public const PERMISSION_GROUPS = [
        'content' => [
            'title' => 'Content Modules',
            'icon' => 'fa-layer-group',
            'desc' => 'Pages, services, blog articles, FAQs, testimonials & banners.',
            'modules' => [
                'pages' => ['label' => 'Pages', 'actions' => ['read', 'write', 'publish', 'delete', 'duplicate']],
                'pages.create' => ['label' => 'Add New Page', 'parent' => 'pages', 'actions' => ['write']],
                'services' => ['label' => 'Services', 'actions' => ['read', 'write', 'publish', 'delete', 'duplicate']],
                'services.categories' => ['label' => 'Service Categories', 'parent' => 'services', 'actions' => ['read', 'write', 'delete', 'duplicate']],
                'blog' => ['label' => 'Blog', 'actions' => ['read', 'write', 'publish', 'delete', 'duplicate']],
                'blog.categories' => ['label' => 'Blog Categories', 'parent' => 'blog', 'actions' => ['read', 'write', 'delete', 'duplicate']],
                'blog.tags' => ['label' => 'Blog Tags', 'parent' => 'blog', 'actions' => ['read', 'write', 'delete']],
                'faqs' => ['label' => 'FAQs', 'actions' => ['read', 'write', 'publish', 'delete', 'duplicate']],
                'faqs.categories' => ['label' => 'FAQ Categories', 'parent' => 'faqs', 'actions' => ['read', 'write', 'delete', 'duplicate']],
                'testimonials' => ['label' => 'Testimonials', 'actions' => ['read', 'write', 'publish', 'delete', 'duplicate']],
                'banners' => ['label' => 'Banners', 'actions' => ['read', 'write', 'publish', 'delete', 'duplicate']],
            ],
        ],
        'site' => [
            'title' => 'Site Management & Access',
            'icon' => 'fa-sliders',
            'desc' => 'Dashboard, media library, navigation menus, leads & settings.',
            'modules' => [
                'dashboard' => ['label' => 'Dashboard', 'actions' => ['read']],
                'media' => ['label' => 'Media Library', 'actions' => ['read', 'write', 'delete']],
                'menus' => ['label' => 'Navigation Menus', 'actions' => ['read', 'write']],
                'inquiries' => ['label' => 'Leads / Inquiries', 'actions' => ['read', 'write', 'delete']],
                'settings' => ['label' => 'Settings & Info', 'actions' => ['read', 'write']],
                'options' => ['label' => 'Global Options (General / SEO / Function)', 'parent' => 'settings', 'actions' => ['read', 'write']],
                'redirects' => ['label' => 'Redirects', 'parent' => 'settings', 'actions' => ['read', 'write', 'delete']],
            ],
        ],
    ];

    public static function allPermissionGroups(): array
    {
        $groups = self::PERMISSION_GROUPS;

        if (\Illuminate\Support\Facades\Schema::hasTable('acf_post_types')) {
            $customTypes = \App\Models\AcfPostType::where('is_active', true)
                ->where('is_builtin', false)
                ->orderBy('sort_order')
                ->orderBy('plural_label')
                ->get();

            if ($customTypes->isNotEmpty()) {
                $cptModules = [];
                foreach ($customTypes as $pt) {
                    $cptKey = 'cpt_' . $pt->post_type_key;
                    $cptModules[$cptKey] = [
                        'label' => $pt->plural_label,
                        'actions' => ['read', 'write', 'publish', 'delete', 'duplicate'],
                    ];
                    foreach ($pt->linkedTaxonomies() as $tax) {
                        $cptModules["{$cptKey}.{$tax->taxonomy_key}"] = [
                            'label' => $tax->plural_label,
                            'parent' => $cptKey,
                            'actions' => ['read', 'write', 'delete'],
                        ];
                    }
                }

                $groups['custom_post_types'] = [
                    'title' => 'Custom Post Types',
                    'icon' => 'fa-thumbtack',
                    'desc' => 'ACF custom post types and their linked categories & tags.',
                    'modules' => $cptModules,
                ];
            }
        }

        return $groups;
    }

    public function canDuplicateModule(string $module): bool
    {
        if (!$this->canAccessAdmin() || !$this->canAccessModule($module)) {
            return false;
        }

        if ($this->canPerform($module, 'duplicate')) {
            return true;
        }

        $baseModule = explode('.', $module, 2)[0];
        if ((\App\Models\Setting::get("module_duplicate_{$module}", '0') === '1'
            || \App\Models\Setting::get("module_duplicate_{$baseModule}", '0') === '1')
            && $this->canPerform($module, 'write')) {
            return true;
        }

        return false;
    }

    public function canPerform(string $module, string $action = 'read'): bool
    {
        if ($action === 'delete_permanently') {
            $action = 'delete';
        }
        if ($action === 'duplicate') {
            if (!$this->canAccessAdmin()) {
                return false;
            }
            return is_array($this->module_permissions)
                && array_key_exists($module, $this->module_permissions)
                && is_array($this->module_permissions[$module])
                && !empty($this->module_permissions[$module]['duplicate']);
        }
        if ($this->role === 'superadmin') {
            return true;
        }
        if (in_array($module, ['acf', 'modules', 'users', 'smtp'], true)) {
            return false;
        }
        if ($module === 'dashboard' || $module === 'profile') {
            return $this->canAccessAdmin();
        }
        if ($this->role === 'author') {
            return $module === 'blog' && in_array($action, ['read', 'write'], true);
        }
        if (is_array($this->module_permissions)) {
            if (array_key_exists($module, $this->module_permissions)) {
                $entry = $this->module_permissions[$module];
                return is_array($entry) ? !empty($entry[$action]) : in_array($module, $this->module_permissions, true);
            }
            if (str_contains($module, '.')) {
                $parent = explode('.', $module, 2)[0];
                if (array_key_exists($parent, $this->module_permissions) && is_array($this->module_permissions[$parent])) {
                    return !empty($this->module_permissions[$parent][$action]);
                }
            }
            if (in_array($module, ['options', 'redirects'], true) && array_key_exists('settings', $this->module_permissions) && is_array($this->module_permissions['settings'])) {
                return !empty($this->module_permissions['settings'][$action]);
            }
            return in_array($module, $this->module_permissions, true);
        }
        if ($this->role === 'admin') {
            return true;
        }
        if ($this->role === 'editor') {
            $editorModules = ['media', 'pages', 'banners', 'blog', 'blog.categories', 'blog.tags', 'testimonials', 'services', 'services.categories', 'faqs', 'faqs.categories'];
            return in_array($module, $editorModules, true);
        }
        return false;
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->role === 'superadmin') {
            return true;
        }
        if (in_array($module, ['acf', 'modules', 'users', 'smtp'], true)) {
            return false;
        }
        if ($module === 'dashboard' || $module === 'profile') {
            return true;
        }
        if ($this->role === 'author') {
            return $module === 'blog';
        }
        if (is_array($this->module_permissions)) {
            if (array_key_exists($module, $this->module_permissions)) {
                $entry = $this->module_permissions[$module];
                return is_array($entry) ? in_array(true, $entry, true) : in_array($module, $this->module_permissions, true);
            }
            if (str_contains($module, '.')) {
                $parent = explode('.', $module, 2)[0];
                if (array_key_exists($parent, $this->module_permissions) && is_array($this->module_permissions[$parent])) {
                    return in_array(true, $this->module_permissions[$parent], true);
                }
            }
            if (in_array($module, ['options', 'redirects'], true) && array_key_exists('settings', $this->module_permissions) && is_array($this->module_permissions['settings'])) {
                return in_array(true, $this->module_permissions['settings'], true);
            }
            return in_array($module, $this->module_permissions, true);
        }
        if ($this->role === 'admin') {
            return true;
        }
        if ($this->role === 'editor') {
            $editorModules = ['media', 'pages', 'banners', 'blog', 'blog.categories', 'blog.tags', 'testimonials', 'services', 'services.categories', 'faqs', 'faqs.categories'];
            return in_array($module, $editorModules, true);
        }
        return false;
    }

    public function canAccessAnyModule(array $modules): bool
    {
        foreach ($modules as $mod) {
            if ($this->canAccessModule($mod)) {
                return true;
            }
        }
        return false;
    }

    public static function generateUniqueUsername(string $seed, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::slug($seed, '_');
        $base = $base !== '' ? substr($base, 0, 60) : 'user';
        $candidate = $base;
        $i = 2;

        while (static::where('username', $candidate)
            ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $candidate = substr($base, 0, 54) . '_' . $i;
            $i++;
        }

        return $candidate;
    }

    public function getDisplayNameAttribute($value): string
    {
        if (!empty($value)) {
            return $value;
        }
        if (!empty($this->first_name) || !empty($this->last_name)) {
            return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        }
        return $this->name ?? 'User';
    }

    public function getInitialsAttribute(): string
    {
        return \Illuminate\Support\Str::of($this->display_name)->explode(' ')->filter()->take(2)
            ->map(fn ($word) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($word, 0, 1)))
            ->join('');
    }

    public function getAvatarUrlAttribute(): string
    {
        if (!empty($this->avatar)) {
            return str_starts_with($this->avatar, 'http') ? $this->avatar : asset($this->avatar);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->display_name) . '&background=ff3f6c&color=dce995&bold=true';
    }

    public function adminTheme(): string
    {
        $key = $this->theme_preference === 'brand-lime' ? 'brand-ink' : $this->theme_preference;

        return array_key_exists($key, array_merge(...array_values(config('admin-themes'))))
            || ($key === 'custom' && $this->custom_admin_colors) ? $key : 'default';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['superadmin', 'admin']);
    }

    public function canAccessAdmin(): bool
    {
        return in_array($this->role, ['superadmin', 'admin', 'editor'], true) && $this->status === 'active';
    }
}



