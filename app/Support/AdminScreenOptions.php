<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

class AdminScreenOptions
{
    public static function perPage(Request $request, string $screenId, int $default = 20, int $min = 1, int $max = 200): int
    {
        $userId = $request->user()?->id;
        $key = $userId ? "screen_per_page_{$userId}_{$screenId}" : null;

        if ($request->filled('per_page')) {
            $val = max($min, min($max, (int) $request->input('per_page')));
            if ($key) {
                Setting::set($key, (string) $val, 'admin_screen_options');
            }
            return $val;
        }

        if ($key) {
            $saved = Setting::get($key);
            if ($saved !== null && is_numeric($saved)) {
                return max($min, min($max, (int) $saved));
            }
        }

        return $default;
    }

    public static function columnsFor(?int $userId, string $screenId): array
    {
        if (!$userId) {
            return [];
        }
        $raw = Setting::get("screen_cols_{$userId}_{$screenId}");
        if (!$raw) {
            return [];
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
