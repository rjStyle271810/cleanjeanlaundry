<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = '/' . ltrim($request->path(), '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        $normalized = strtolower($path);

        if ($normalized === '/admin' || str_starts_with($normalized, '/admin/') || str_starts_with($normalized, '/api/') || $normalized === '/up') {
            return $next($request);
        }

        try {
            $redirects = Cache::rememberForever(Redirect::CACHE_KEY, function () {
                if (!Schema::hasTable('redirects')) {
                    return [];
                }

                return Redirect::where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get(['id', 'source_path', 'target_url', 'status_code'])
                    ->unique('source_path')
                    ->keyBy('source_path')
                    ->map(fn (Redirect $r) => [
                        'id' => $r->id,
                        'target_url' => $r->target_url,
                        'status_code' => $r->status_code,
                    ])
                    ->all();
            });

            $redirect = $redirects[$normalized] ?? null;

            if ($redirect && $redirect['target_url'] !== '') {
                $targetPath = strtolower(Redirect::normalizeSourcePath($redirect['target_url']));
                $isExternal = preg_match('#^https?://#i', $redirect['target_url']);
                if ($isExternal || $targetPath !== $normalized) {
                    Redirect::where('id', $redirect['id'])->increment('hits');
                    $status = in_array((int) $redirect['status_code'], [301, 302], true) ? (int) $redirect['status_code'] : 301;
                    return redirect()->to($redirect['target_url'], $status);
                }
            }
        } catch (\Throwable) {
            return $next($request);
        }

        return $next($request);
    }
}
