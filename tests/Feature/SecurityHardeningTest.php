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
}
