<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * add/update by tanmay das 24-10-26: "is this uploaded file really on the server?"
 *
 * Uploads in this app live in one of two places, and the DB column only holds a relative path:
 *   - the `public` disk (storage/app/public), e.g. tenants/1137/AGREEMENT/agreement_x.pdf
 *   - the public/ folder, rendered as asset('public/'.$path), e.g. upload/applications/...
 * Views use this to show View / Download buttons only when the file exists, instead of a link that 404s.
 */
class StoredFile
{
    /** @var array<string, bool> per-request cache, a page can ask about the same file several times */
    private static array $cache = [];

    public static function exists(?string $path): bool
    {
        $path = trim((string) $path);
        if ($path === '' || str_contains($path, '..')) {
            return false;
        }

        // a full URL (e.g. an external link) can't be checked here, so trust it
        if (preg_match('#^https?://#i', $path)) {
            return true;
        }

        if (array_key_exists($path, self::$cache)) {
            return self::$cache[$path];
        }

        $rel = ltrim(str_replace('\\', '/', $path), '/');
        foreach (['public/', 'storage/'] as $prefix) {
            if (str_starts_with($rel, $prefix)) {
                $rel = substr($rel, strlen($prefix));
            }
        }

        return self::$cache[$path] = is_file(public_path($rel))
            || Storage::disk('public')->exists($rel);
    }
}
