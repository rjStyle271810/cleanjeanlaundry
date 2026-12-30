<?php

namespace App\Http\Controllers;

use App\Models\AcfPostType;
use App\Models\CustomPostEntry;
use App\Models\Page;
use App\Models\SectionPost;
use App\Models\Service;
use App\Models\Setting;
use App\Support\ContentPermalink;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SeoController extends Controller
{
    public function robots(): Response
    {
        $visible = Setting::get('search_engine_visibility', '1') === '1';

        if (!$visible) {
            $lines = [
                'User-agent: *',
                'Disallow: /',
            ];
        } else {
            $lines = [
                'User-agent: *',
                'Allow: /',
                'Disallow: /admin',
                'Disallow: /admin/',
                'Sitemap: ' . url('/sitemap.xml'),
            ];
        }

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function sitemap(): Response
    {
        $urls = [];

        if (ContentPermalink::isModuleEnabled('pages')) {
            foreach (Page::published()->where('page_index', true)->orderBy('id')->get() as $page) {
                $urls[] = [
                    'loc' => $page->slug === 'home' ? route('home') : ContentPermalink::url($page),
                    'lastmod' => ($page->updated_at ?? $page->created_at)?->toAtomString(),
                    'priority' => $page->slug === 'home' ? '1.0' : '0.8',
                ];
            }
        }

        if (ContentPermalink::isPostTypePublic('services')) {
            foreach (Service::published()->where('page_index', true)->orderBy('id')->get() as $service) {
                $urls[] = [
                    'loc' => ContentPermalink::url($service),
                    'lastmod' => ($service->updated_at ?? $service->created_at)?->toAtomString(),
                    'priority' => '0.8',
                ];
            }
        }

        if (ContentPermalink::isPostTypePublic('blog')) {
            foreach (SectionPost::published('blog')->where('page_index', true)->orderBy('id')->get() as $post) {
                $urls[] = [
                    'loc' => ContentPermalink::blogUrl($post),
                    'lastmod' => ($post->updated_at ?? $post->created_at)?->toAtomString(),
                    'priority' => '0.7',
                ];
            }
        }

        if (Schema::hasTable('acf_post_types')) {
            $customTypes = AcfPostType::where('is_active', true)
                ->where('is_builtin', false)
                ->where('is_public', true)
                ->where('publicly_queryable', true)
                ->get();

            foreach ($customTypes as $pt) {
                if (!ContentPermalink::isModuleEnabled('cpt_' . $pt->post_type_key)) {
                    continue;
                }
                $cptQuery = CustomPostEntry::queryForType($pt)->published()->orderBy('id');
                if (Schema::hasColumn($cptQuery->getModel()->getTable(), 'page_index')) {
                    $cptQuery->where('page_index', true);
                }
                foreach ($cptQuery->get() as $entry) {
                    $urls[] = [
                        'loc' => ContentPermalink::customPostUrl($pt, $entry),
                        'lastmod' => ($entry->updated_at ?? $entry->created_at)?->toAtomString(),
                        'priority' => '0.7',
                    ];
                }
            }
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($urls as $item) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . e($item['loc']) . '</loc>';
            if (!empty($item['lastmod'])) {
                $xml[] = '    <lastmod>' . e($item['lastmod']) . '</lastmod>';
            }
            $xml[] = '    <priority>' . e($item['priority']) . '</priority>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml) . "\n", 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
