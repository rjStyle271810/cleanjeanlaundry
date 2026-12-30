<?php

namespace Tests\Feature;

use App\Models\AcfFieldValue;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SectionPost;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Support\ThemeChrome;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ImprovementHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_cache_is_populated_and_invalidated_on_update(): void
    {
        Setting::set('site_name', 'Initial Laundry');
        $this->assertSame('Initial Laundry', Setting::get('site_name'));

        // Updating via Eloquent should automatically invalidate the cached value
        Setting::set('site_name', 'Updated Laundry');
        $this->assertSame('Updated Laundry', Setting::get('site_name'));
    }

    public function test_password_reset_otp_locks_out_after_five_failed_attempts(): void
    {
        $email = 'admin@example.com';
        User::factory()->create([
            'email' => $email,
            'role' => 'admin',
            'status' => 'active',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => $email,
            'token' => Hash::make('123456'),
            'created_at' => now(),
        ]);

        for ($i = 1; $i <= 4; $i++) {
            $response = $this->withSession(['password_reset_email' => $email])
                ->post(route('password.verify.submit'), ['code' => '000000']);
            $response->assertSessionHasErrors('code');
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $email]);
        }

        // 5th invalid attempt should invalidate the token and redirect to password.request
        $fifth = $this->withSession(['password_reset_email' => $email])
            ->post(route('password.verify.submit'), ['code' => '000000']);
        $fifth->assertRedirect(route('password.request'));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $email]);
        $this->assertNull(Cache::get('password_reset_attempts:' . sha1($email)));
    }

    public function test_media_upload_rejects_disallowed_mime_type(): void
    {
        $admin = User::factory()->create([
            'role' => 'superadmin',
            'status' => 'active',
        ]);

        // Pretend an executable/PHP script is named .txt or .pdf with mismatched MIME
        $fakeFile = UploadedFile::fake()->create('payload.exe', 10, 'application/x-msdownload');

        $response = $this->actingAs($admin)->post(route('admin.media.store'), [
            'file' => $fakeFile,
        ]);

        $response->assertSessionHasErrors('file');
    }

    public function test_theme_chrome_resolve_link_blocks_unsafe_schemes(): void
    {
        $this->assertSame('', ThemeChrome::resolveLink('javascript:alert(1)'));
        $this->assertSame('', ThemeChrome::resolveLink("https://example.com\nfoo"));
        $this->assertSame('#services', ThemeChrome::resolveLink('#services'));
        $this->assertSame('mailto:info@example.com', ThemeChrome::resolveLink('mailto:info@example.com'));
    }

    public function test_redirect_middleware_caches_active_redirects_and_invalidates_on_change(): void
    {
        $redirect = Redirect::create([
            'source_path' => '/old-page',
            'target_url' => '/new-page',
            'status_code' => 301,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get('/old-page');
        $response->assertRedirect('/new-page');
        $this->assertArrayHasKey('/old-page', Cache::get(Redirect::CACHE_KEY));

        $redirect->update(['target_url' => '/updated-page']);
        $this->assertNull(Cache::get(Redirect::CACHE_KEY));

        $second = $this->get('/old-page');
        $second->assertRedirect('/updated-page');
    }

    public function test_robots_txt_respects_search_engine_visibility_setting(): void
    {
        Setting::set('search_engine_visibility', '1');
        $visible = $this->get('/robots.txt');
        $visible->assertOk();
        $this->assertStringContainsString('Allow: /', $visible->getContent());
        $this->assertStringContainsString('Sitemap:', $visible->getContent());

        Setting::set('search_engine_visibility', '0');
        $hidden = $this->get('/robots.txt');
        $hidden->assertOk();
        $this->assertStringContainsString('Disallow: /', $hidden->getContent());
    }

    public function test_sitemap_xml_lists_published_indexable_pages(): void
    {
        Page::create([
            'title' => 'Home',
            'slug' => 'home',
            'status' => 'published',
            'page_index' => true,
        ]);

        Service::create([
            'title' => 'Laundry Pickup',
            'slug' => 'laundry-pickup',
            'status' => 'published',
            'page_index' => true,
        ]);

        SectionPost::create([
            'kind' => 'blog',
            'title' => 'Care Guide',
            'slug' => 'care-guide',
            'status' => 'published',
            'page_index' => true,
        ]);

        $response = $this->get('/sitemap.xml');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $this->assertStringContainsString('<urlset', $response->getContent());
        $this->assertStringContainsString(route('home'), $response->getContent());
        $this->assertStringContainsString('laundry-pickup', $response->getContent());
        $this->assertStringContainsString('care-guide', $response->getContent());
    }

    public function test_acf_options_cache_invalidates_when_option_saved(): void
    {
        $opt = AcfFieldValue::create([
            'entity_type' => 'option',
            'entity_id' => 0,
            'field_name' => 'site_tagline_test',
            'value' => 'First',
        ]);

        $this->assertSame('First', AcfFieldValue::cachedOptions()->get('site_tagline_test')?->value);

        $opt->update(['value' => 'Second']);
        $this->assertNull(Cache::get(AcfFieldValue::OPTIONS_CACHE_KEY));
        $this->assertSame('Second', AcfFieldValue::cachedOptions()->get('site_tagline_test')?->value);
    }

    public function test_theme_head_renders_open_graph_twitter_and_json_ld_schema(): void
    {
        $html = view('theme.head', [
            'icon' => null,
            'social' => [
                'title' => 'Clean Jean SEO Title',
                'description' => 'Fast laundry pickup',
                'image' => 'https://example.com/og.jpg',
                'card' => 'summary_large_image',
            ],
            'canonicalUrl' => 'https://example.com/about-us',
        ])->render();

        $this->assertStringContainsString('<meta property="og:type" content="website">', $html);
        $this->assertStringContainsString('<meta property="og:url" content="https://example.com/about-us">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="Clean Jean SEO Title">', $html);
        $this->assertStringContainsString('application/ld+json', $html);
        $this->assertStringContainsString('LaundryService', $html);
    }

    public function test_frontend_page_cache_hits_and_invalidates_on_content_or_asset_clear(): void
    {
        $page = Page::create([
            'title' => 'Speed Test Page',
            'slug' => 'speed-test-page',
            'status' => 'published',
            'content' => '<p>Initial content</p>',
        ]);

        $first = $this->get('/speed-test-page');
        $first->assertOk();
        $first->assertHeader('X-CJ-Cache', 'MISS');

        $second = $this->get('/speed-test-page');
        $second->assertOk();
        $second->assertHeader('X-CJ-Cache', 'HIT');

        // Updating page content bumps contentVersion automatically
        $page->update(['content' => '<p>Updated content</p>']);
        $third = $this->get('/speed-test-page');
        $third->assertOk();
        $third->assertHeader('X-CJ-Cache', 'MISS');
        $third->assertSee('Updated content', false);

        // Clearing all cache bumps assetVersion too
        $prevAsset = \App\Support\PageCache::assetVersion();
        usleep(2000);
        \App\Support\PageCache::clearAll();
        $this->assertNotSame($prevAsset, \App\Support\PageCache::assetVersion());
    }
}
