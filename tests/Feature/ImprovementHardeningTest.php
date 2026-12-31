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

    public function test_superadmin_homepage_selection_redirects_selected_slug_and_restores_home_slug(): void
    {
        $homePage = Page::create([
            'title' => 'Home',
            'slug' => 'home',
            'template' => 'home',
            'status' => 'published',
            'content' => '<p>Default Home Content</p>',
        ]);
        $blogPage = Page::create([
            'title' => 'Blog',
            'slug' => 'blog',
            'template' => 'blog',
            'status' => 'published',
            'content' => '<p>Blog Page Content</p>',
        ]);

        // Default (no home_page_id set): / renders Home, and /home still opens at /home
        $this->get('/')->assertOk();
        $this->get('/home')->assertOk();

        $admin = \App\Models\User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $superadmin = \App\Models\User::factory()->create(['role' => 'superadmin', 'status' => 'active']);

        // Non-superadmin cannot see or change home_page_id
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertDontSee('name="home_page_id"', false);

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), ['site_name' => 'Clean Jean', 'home_page_id' => $blogPage->id])
            ->assertRedirect();
        $this->assertSame('', (string) Setting::get('home_page_id', ''));

        // Superadmin sets Blog as Homepage
        $this->actingAs($superadmin)
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('name="home_page_id"', false);

        $this->actingAs($superadmin)
            ->post(route('admin.settings.update'), ['site_name' => 'Clean Jean', 'home_page_id' => $blogPage->id])
            ->assertRedirect();

        $this->assertSame((string) $blogPage->id, (string) Setting::get('home_page_id'));

        // Now / renders Blog, /blog redirects to /, and /home opens normally
        $this->get('/')->assertOk()->assertSee('<title>Blog</title>', false);
        $this->get('/blog')->assertRedirect(route('home'));
        $this->get('/home')->assertOk();

        // Reset Homepage back to Home
        $this->actingAs($superadmin)
            ->post(route('admin.settings.update'), ['site_name' => 'Clean Jean', 'home_page_id' => $homePage->id])
            ->assertRedirect();

        $this->get('/')->assertOk();
        $this->get('/home')->assertRedirect(route('home'));
    }

    public function test_thank_you_page_as_homepage_renders_without_500_and_menu_uses_content_permalink(): void
    {
        $homePage = Page::create([
            'title' => 'Home',
            'slug' => 'home',
            'template' => 'home',
            'status' => 'published',
        ]);
        $thankYou = Page::create([
            'title' => 'Thank You',
            'slug' => 'thank-you',
            'template' => 'thank_you',
            'status' => 'published',
            'content' => '<p>Thanks!</p>',
        ]);

        Setting::set('home_page_id', (string) $thankYou->id);

        $this->get('/')->assertOk()->assertSee('Thank You', false);
        $this->get('/thank-you')->assertRedirect(route('home'));

        $menu = \App\Models\Menu::create(['name' => 'Header', 'slug' => 'header', 'location' => 'header', 'is_active' => true]);
        $superadmin = \App\Models\User::factory()->create(['role' => 'superadmin', 'status' => 'active']);

        $res = $this->actingAs($superadmin)->postJson(route('admin.menus.add-item', $menu), [
            'type' => 'page',
            'page_ids' => [$homePage->id],
        ]);
        $res->assertOk();
        $this->assertSame(route('pages.show', 'home'), $res->json('items.0.url'));
    }

    public function test_menu_save_deletes_staged_removed_items_and_creates_new_items_without_error(): void
    {
        $menu = \App\Models\Menu::create(['name' => 'Header', 'slug' => 'header', 'location' => 'header', 'is_active' => true]);
        $keep = $menu->items()->create(['title' => 'Keep', 'url' => '/keep', 'type' => 'custom', 'sort_order' => 1]);
        $remove = $menu->items()->create(['title' => 'Remove', 'url' => '/remove', 'type' => 'custom', 'sort_order' => 2]);
        $superadmin = \App\Models\User::factory()->create(['role' => 'superadmin', 'status' => 'active']);

        $res = $this->actingAs($superadmin)->put(route('admin.menus.update', $menu), [
            'name' => 'Header',
            'location' => 'header',
            'menu_structure' => json_encode([
                ['id' => $keep->id, 'parent_id' => null, 'title' => 'Keep Updated', 'css_class' => 'nav-keep'],
                ['id' => -1, 'parent_id' => null, 'title' => 'New Item', 'url' => '/new', 'type' => 'custom', 'css_class' => null],
            ]),
        ]);

        $res->assertRedirect();
        $this->assertDatabaseMissing('menu_items', ['id' => $remove->id]);
        $this->assertDatabaseHas('menu_items', ['id' => $keep->id, 'title' => 'Keep Updated', 'css_class' => 'nav-keep']);
        $this->assertDatabaseHas('menu_items', ['menu_id' => $menu->id, 'title' => 'New Item', 'url' => '/new']);
    }
}
