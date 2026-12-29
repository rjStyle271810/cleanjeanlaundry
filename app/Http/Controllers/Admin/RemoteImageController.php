<?php

namespace App\Http\Controllers\Admin;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RemoteImageController
{
    public function __invoke(Request $request)
    {
        $url = $request->validate(['url' => 'required|string|max:8192|url:http,https'])['url'];
        $file = tmpfile();
        try {
            for ($hop = 0; $hop < 4; $hop++) {
                $uri = new Uri($url);
                $host = $uri->getHost();
                $ip = gethostbyname($host);
                if (!in_array($uri->getScheme(), ['http', 'https'], true) || $uri->getUserInfo() !== ''
                    || $uri->getPort() !== null || !preg_match('/^[a-z0-9.-]+$/iD', $host)
                    || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
                    || str_starts_with($ip, '0.') || (int) explode('.', $ip)[0] >= 224) {
                    break;
                }
                $port = $uri->getScheme() === 'https' ? 443 : 80;
                $curl = curl_init((string) $uri);
                rewind($file);
                ftruncate($file, 0);
                curl_setopt_array($curl, [
                    CURLOPT_PROXY => '',
                    CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                    CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"],
                    CURLOPT_CONNECTTIMEOUT => 5,
                    CURLOPT_TIMEOUT => 20,
                    CURLOPT_WRITEFUNCTION => static function ($handle, $chunk) use ($file) {
                        return ftell($file) + strlen($chunk) <= 50 * 1024 * 1024 ? fwrite($file, $chunk) : 0;
                    },
                ]);
                $ok = curl_exec($curl);
                $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                $redirect = curl_getinfo($curl, CURLINFO_REDIRECT_URL);
                curl_close($curl);
                if (!$ok) break;
                if ($status >= 300 && $status < 400 && $redirect) {
                    $url = (string) UriResolver::resolve($uri, new Uri($redirect));
                    continue;
                }
                $info = @getimagesize(stream_get_meta_data($file)['uri']);
                if ($status !== 200 || !$info || !in_array($info['mime'], ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/avif'], true)) {
                    break;
                }
                rewind($file);
                return response()->stream(function () use ($file) {
                    fpassthru($file);
                    fclose($file);
                }, 200, ['Content-Type' => $info['mime'], 'Content-Length' => fstat($file)['size'], 'Cache-Control' => 'no-store']);
            }
        } catch (\InvalidArgumentException) {
            // Invalid redirect target.
        }
        fclose($file);
        throw ValidationException::withMessages(['url' => 'Could not read this public image. Copy the image itself and paste it here.']);
    }
}
