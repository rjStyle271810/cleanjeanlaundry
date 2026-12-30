<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class FrontendPageCache
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->shouldCacheRequest($request)) {
            return $next($request);
        }

        $cacheKey = 'cj.page_html.' . PageCache::versionToken() . '.' . sha1($request->fullUrl());
        $etag = '"' . md5($cacheKey) . '"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, [
                'ETag' => $etag,
                'Cache-Control' => 'no-cache, must-revalidate',
                'Vary' => 'Accept-Encoding',
            ]);
        }

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return response($cached, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'ETag' => $etag,
                'Cache-Control' => 'no-cache, must-revalidate',
                'Vary' => 'Accept-Encoding',
                'X-CJ-Cache' => 'HIT',
            ]);
        }

        $response = $next($request);

        if ($this->shouldCacheResponse($request, $response)) {
            $html = $response->getContent();
            if (is_string($html) && $html !== '') {
                Cache::put($cacheKey, $html, now()->addHours(12));
                $response->headers->set('ETag', $etag);
                $response->headers->set('Cache-Control', 'no-cache, must-revalidate');
                $response->headers->set('Vary', 'Accept-Encoding');
                $response->headers->set('X-CJ-Cache', 'MISS');
            }
        }

        return $response;
    }

    private function shouldCacheRequest(Request $request): bool
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return false;
        }

        if ($request->query() !== []) {
            return false;
        }

        if (Auth::check()) {
            return false;
        }

        if ($request->hasSession() && $request->session()->hasAny(['clean_jean_success', 'clean_jean_warning', 'newsletter_warning', 'errors'])) {
            return false;
        }

        $path = trim($request->path(), '/');
        if ($path === 'admin' || str_starts_with($path, 'admin/')
            || str_starts_with($path, 'api/')
            || in_array($path, ['up', 'sitemap.xml', 'robots.txt', 'thank-you'], true)) {
            return false;
        }

        try {
            $loginPath = trim((string) Setting::get('admin_login_path', 'manage'), '/') ?: 'manage';
            if ($path === $loginPath || str_starts_with($path, $loginPath . '/')) {
                return false;
            }
        } catch (\Throwable) {
        }

        return true;
    }

    private function shouldCacheResponse(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        if (Auth::check()) {
            return false;
        }

        if ($request->hasSession() && $request->session()->hasAny(['clean_jean_success', 'clean_jean_warning', 'newsletter_warning', 'errors'])) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');

        return str_contains($contentType, 'text/html');
    }
}
