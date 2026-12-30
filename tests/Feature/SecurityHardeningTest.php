<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;
    public function test_rich_text_strips_xss_payloads(): void
    {
        $dirty = '<p>Hello <script>alert(1)</script><img src="https://example.com/a.jpg" onerror="alert(2)"><strong>World</strong></p>';
        $clean = RichText::render($dirty);

        $this->assertStringNotContainsString('<script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringContainsString('<strong>World</strong>', $clean);
    }

    public function test_security_headers_middleware_sets_baseline_headers(): void
    {
        $middleware = new SecurityHeaders();
        $request = Request::create('/test', 'GET');
        $response = $middleware->handle($request, fn () => new Response('ok'));

        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertSame('camera=(), microphone=(), geolocation=()', $response->headers->get('Permissions-Policy'));
        $this->assertNull($response->headers->get('Strict-Transport-Security'));

        $httpsRequest = Request::create('https://example.com/test', 'GET');
        $httpsResponse = $middleware->handle($httpsRequest, fn () => new Response('ok'));
        $this->assertSame('max-age=31536000; includeSubDomains', $httpsResponse->headers->get('Strict-Transport-Security'));
    }

    public function test_non_superadmin_cannot_clear_application_cache(): void
    {
        $editor = User::factory()->create([
            'role' => 'editor',
            'status' => 'active',
        ]);

        $response = $this->actingAs($editor)->post(route('admin.cache.clear'));
        $response->assertForbidden();
    }

    public function test_admin_login_url_setting_is_visible_and_editable_only_by_superadmin(): void
    {
        \App\Models\Setting::set('admin_login_path', 'secret-door');

        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
        $superadmin = User::factory()->create([
            'role' => 'superadmin',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('name="admin_login_path"', false);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'site_name' => 'Clean Jean Laundry',
                'admin_login_path' => 'hacked-path',
            ])
            ->assertRedirect();

        $this->assertSame('secret-door', \App\Models\Setting::get('admin_login_path'));

        $this->actingAs($superadmin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('name="admin_login_path"', false);

        $this->actingAs($superadmin)
            ->post(route('admin.settings.update'), [
                'site_name' => 'Clean Jean Laundry',
                'admin_login_path' => 'portal/entry',
            ])
            ->assertRedirect();

        $this->assertSame('portal/entry', \App\Models\Setting::get('admin_login_path'));
    }

    public function test_wrong_admin_and_login_links_return_404_instead_of_redirect(): void
    {
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/settings')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
        $this->get('/login')->assertNotFound();
    }
}
