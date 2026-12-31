<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        $sections = config('shared-sections');
        $section = $request->query('section');

        if (is_string($section) && isset($sections[$section])) {
            $values = Setting::where('group', 'shared_sections')->pluck('value', 'key');

            return view('admin.settings.section', compact('sections', 'section', 'values'));
        }

        return view('admin.settings.index', ['sections' => $sections, 'generalValues' => Setting::publicSettings()]);
    }

    public function update(Request $request)
    {
        $section = $request->query('section');
        if (is_string($section) && isset(config('shared-sections')[$section])) {
            $rules = [];
            foreach (config("shared-sections.$section.fields") as $key => $label) {
                $rules[$key] = ['nullable', 'string', 'max:'.(str_ends_with($key, 'content') ? 10000 : 255)];
                if ($key === 'button_url') {
                    $rules[$key][] = 'regex:~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[a-zA-Z0-9_-]+)$~i';
                }
            }
            if ($section === 'process') {
                $rules += [
                    'steps_present' => 'sometimes|accepted',
                    'steps' => 'nullable|array|max:30',
                    'steps.*' => 'array:title,content',
                    'steps.*.title' => 'nullable|required_with:steps.*.content|string|max:255',
                    'steps.*.content' => 'nullable|string|max:10000',
                ];
            }

            $validated = $request->validate($rules);
            if ($section === 'process' && (isset($validated['steps_present']) || array_key_exists('steps', $validated))) {
                $steps = array_values(array_filter($validated['steps'] ?? [], fn ($step) => filled($step['title'] ?? null)));
                Setting::set('process_steps', json_encode($steps, JSON_THROW_ON_ERROR), 'shared_sections', 'json');
            }

            foreach (array_intersect_key($validated, config("shared-sections.$section.fields")) as $key => $value) {
                Setting::set($section.'_'.$key, $value, 'shared_sections');
            }

            return back()->with('success', 'Section settings updated.');
        }

        $rules = array_fill_keys(array_keys(config('site-settings')), 'nullable|string|max:500');
        $rules['site_name'] = 'required|string|max:255';
        $rules['site_intro'] = 'nullable|string|max:10000';
        $rules['contact_email'] = 'nullable|email|max:255';
        $isSuperAdmin = $request->user()?->isSuperAdmin() ?? false;
        if ($isSuperAdmin) {
            $rules['admin_login_path'] = ['nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+(?:\/[a-z0-9-]+)*$/'];
            $rules['home_page_id'] = ['nullable', 'integer', 'exists:pages,id'];
        }
        $validated = $request->validate($rules);
        $validated['search_engine_visibility'] = $request->boolean('search_engine_visibility') ? '1' : '0';
        $validated['accessibility_tools_enabled'] = $request->boolean('accessibility_tools_enabled') ? '1' : '0';
        if ($isSuperAdmin) {
            $validated['admin_login_path'] = trim((string) ($validated['admin_login_path'] ?? ''), '/') ?: 'manage';
            $validated['home_page_id'] = isset($validated['home_page_id']) && $validated['home_page_id'] !== '' ? (string) $validated['home_page_id'] : '';
        } else {
            unset($validated['admin_login_path'], $validated['home_page_id']);
        }

        foreach ($validated as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value ?? '']);
        }

        return back()->with('success', 'Settings updated successfully.');
    }

    public function authSettings()
    {
        $defaults = $this->authSettingDefaults();
        $stored = Setting::where('group', 'auth_settings')->pluck('value', 'key')->all();
        $values = array_merge($defaults, array_filter($stored, fn ($v) => $v !== null && $v !== ''));

        return view('admin.settings.auth', compact('values', 'defaults'));
    }

    public function updateAuthSettings(Request $request)
    {
        $defaults = $this->authSettingDefaults();
        $rules = [];
        foreach (array_keys($defaults) as $key) {
            $rules[$key] = ['nullable', 'string', 'max:'.(str_contains($key, '_description') || str_contains($key, '_subtitle') ? 500 : 255)];
        }

        $validated = $request->validate($rules);

        foreach (array_keys($defaults) as $key) {
            Setting::set($key, (string) ($validated[$key] ?? ''), 'auth_settings');
        }

        return back()->with('success', 'Auth settings updated successfully.');
    }

    public function whatsappSettings()
    {
        $defaults = $this->whatsappSettingDefaults();
        $stored = Setting::where('group', 'whatsapp')->pluck('value', 'key')->all();
        $values = array_merge($defaults, $stored);

        return view('admin.settings.whatsapp', compact('values', 'defaults'));
    }

    public function updateWhatsappSettings(Request $request)
    {
        $validated = $request->validate([
            'whatsapp_phone' => 'nullable|string|max:30',
            'whatsapp_message' => 'nullable|string|max:500',
            'whatsapp_label' => 'nullable|string|max:80',
            'whatsapp_position' => 'required|in:bottom-right,bottom-left,middle-right,middle-left',
            'whatsapp_color' => ['nullable', 'string', 'max:20', 'regex:/^#[0-9a-fA-F]{3,8}$/'],
        ]);

        Setting::set('whatsapp_enabled', $request->boolean('whatsapp_enabled') ? '1' : '0', 'whatsapp');
        Setting::set('whatsapp_new_tab', $request->boolean('whatsapp_new_tab') ? '1' : '0', 'whatsapp');
        Setting::set('whatsapp_phone', trim((string) ($validated['whatsapp_phone'] ?? '')), 'whatsapp');
        Setting::set('whatsapp_message', trim((string) ($validated['whatsapp_message'] ?? '')), 'whatsapp');
        Setting::set('whatsapp_label', trim((string) ($validated['whatsapp_label'] ?? '')), 'whatsapp');
        Setting::set('whatsapp_position', $validated['whatsapp_position'], 'whatsapp');
        Setting::set('whatsapp_color', $validated['whatsapp_color'] ?: '#25D366', 'whatsapp');

        return back()->with('success', 'WhatsApp settings updated successfully.');
    }

    private function whatsappSettingDefaults(): array
    {
        return [
            'whatsapp_enabled' => '1',
            'whatsapp_phone' => '+353858618330',
            'whatsapp_message' => 'Hello Clean Jean Laundry, I would like to inquire about your services.',
            'whatsapp_label' => 'Chat on WhatsApp',
            'whatsapp_position' => 'bottom-right',
            'whatsapp_color' => '#25D366',
            'whatsapp_new_tab' => '1',
        ];
    }

    private function authSettingDefaults(): array
    {
        return [
            'auth_admin_login_image' => 'assets/admin/images/auth/login-illustration.svg',
            'auth_admin_login_title' => 'Welcome Back',
            'auth_admin_login_description' => 'Sign in to manage your website content, services, media library, and customer enquiries.',
            'auth_admin_register_image' => 'assets/admin/images/auth/signup-illustration.svg',
            'auth_admin_register_title' => 'Create Your Account',
            'auth_admin_register_description' => 'Join Sayo Bright Future to collaborate on pages, services, blog articles, and media assets.',
            'auth_admin_forgot_image' => 'assets/admin/images/auth/verify-illustration.svg',
            'auth_admin_forgot_title' => 'Recover Your Access',
            'auth_admin_forgot_description' => 'Enter your registered email address and we will send a 6-digit security code to verify your identity.',
        ];
    }
}
