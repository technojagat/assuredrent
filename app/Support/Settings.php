<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    const CACHE_KEY = 'app_settings_kv';

    public static function all(): array {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            return Setting::query()
                ->get()
                ->mapWithKeys(fn($s) => [$s->key => $s->value])
                ->toArray();
        });
    }

    public static function get(string $key, $default = null) {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * add/update by tanmay das 19-10-26: how many months after the final move-in date the tenant and the
     * landlord may rate each other or file a complaint (admin/settings -> Complaints & Ratings). It was
     * hard-coded as 3 in ten places. 0 = straight after move-in. Missing or non-numeric -> 3.
     */
    public static function feedbackWaitMonths(): int {
        $raw = self::get('FEEDBACK_WAIT_MONTHS');

        return is_numeric($raw) ? max(0, min(60, (int) $raw)) : 3;
    }

    /** The moment ratings/complaints open for a tenancy, or null when there is no final move-in date. */
    public static function feedbackOpensAt($finalMoveIn): ?\Carbon\Carbon {
        if (empty($finalMoveIn)) {
            return null;
        }

        // NoOverflow: 30 Nov + 3 months = 28 Feb, never 2 Mar
        return \Carbon\Carbon::parse($finalMoveIn)->startOfDay()->addMonthsNoOverflow(self::feedbackWaitMonths());
    }

    /** True once ratings/complaints are open for a tenancy with this final move-in date. */
    public static function feedbackOpen($finalMoveIn): bool {
        $opensAt = self::feedbackOpensAt($finalMoveIn);

        return $opensAt !== null && now()->gte($opensAt);
    }

    /**
     * add/update by tanmay das 29-08-26: a social URL ready to put in an href.
     *
     * The admin can type a bare domain ("facebook.com"), and a scheme-less href is treated by the
     * browser as a RELATIVE path -- "facebook.com" from the homepage resolved to
     * http://localhost/assuredrent/facebook.com, so every such link 404'd instead of leaving the
     * site. Anything without a scheme therefore gets https:// prefixed here.
     *
     * Blank or "#" means "no destination" (the documented convention on the Social Links tab):
     * the icon still renders, linking to "#".
     */
    public static function socialUrl(string $key): string {
        $raw = trim((string) self::get($key, ''));

        if ($raw === '' || $raw === '#') {
            return '#';
        }

        foreach (['http://', 'https://', '//', 'mailto:', 'tel:'] as $scheme) {
            if (stripos($raw, $scheme) === 0) {
                return $raw;
            }
        }

        return 'https://' . ltrim($raw, '/');
    }

    /**
     * add/update by tanmay das 29-08-26: the WhatsApp number as a wa.me link, or '#' when unset.
     * wa.me takes digits only -- no +, spaces or dashes.
     */
    public static function whatsappUrl(): string {
        $digits = preg_replace('/[^0-9]/', '', (string) self::get('SOCIAL_WHATSAPP_NUMBER', ''));

        return $digits === '' ? '#' : 'https://wa.me/' . $digits;
    }

    /**
     * add/update by tanmay das 29-08-26: the WhatsApp number for display, e.g. "+91 9080585337".
     */
    public static function whatsappDisplay(): string {
        $digits = preg_replace('/[^0-9]/', '', (string) self::get('SOCIAL_WHATSAPP_NUMBER', ''));

        if ($digits === '') {
            return '';
        }

        // last 10 digits are the subscriber number; anything before it is the country code
        if (strlen($digits) > 10) {
            return '+' . substr($digits, 0, strlen($digits) - 10) . ' ' . substr($digits, -10);
        }

        return '+' . $digits;
    }

    /** add/update by tanmay das 25-09-26: the maximum credit score (admin/settings -> Credit Score), e.g. 900 */
    public static function creditScoreMax(): int {
        $max = (int) self::get('CREDIT_SCORE_MAX', 900);

        return $max > 0 ? $max : 900;
    }

    /**
     * add/update by tanmay das 25-09-26: the credit bureaus a tenant can pick on step 3, one per line in
     * admin/settings -> Credit Score. Blank lines and duplicates are dropped.
     */
    public static function creditScoreProviders(): array {
        $raw = self::get('CREDIT_SCORE_PROVIDERS');
        if ($raw === null) {
            $raw = "Equifax\nTransUnion";
        }

        return collect(preg_split('/\r\n|\r|\n/', (string) $raw))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->unique(fn ($line) => strtolower($line))
            ->values()
            ->all();
    }

    public static function put(array $kv): void {
        foreach ($kv as $k => $v) {
            $row = Setting::firstOrNew(['key' => $k]);
            if (!$row->exists) $row->is_secret = in_array($k, self::secretKeys(), true);
            $row->value = $v;
            $row->save();
        }
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * add/update by tanmay das 06-10-26: the admin's generic move-in inspection form (Leasing Forms tab),
     * attached to the tenant's email on "Finalize Tenant". Stored as a public-relative path under
     * public/leasing_forms; returns the absolute path only when the file really exists there.
     */
    public static function moveInInspectionPath(): ?string {
        $path = trim((string) self::get('MOVE_IN_INSPECTION_FILE'), " \t\n\r\0\x0B/");
        if ($path === '') return null;
        $dir  = realpath(public_path('leasing_forms'));
        $full = realpath(public_path($path));
        return ($dir && $full && str_starts_with($full, $dir . DIRECTORY_SEPARATOR) && is_file($full)) ? $full : null;
    }

    /**
     * add/update by tanmay das 01-11-26: site logo / favicon chosen on admin/settings -> Logo & Favicon.
     * Stored as a public-relative path under public/upload/branding; falls back to the default file
     * in public/images when nothing is set or the uploaded file is gone.
     */
    public static function brandingPath(string $key): ?string {
        $path = trim((string) self::get($key), " \t\n\r\0\x0B/");
        if ($path === '' || !str_starts_with($path, 'upload/branding/') || str_contains($path, '..')) return null;
        return is_file(public_path($path)) ? $path : null;
    }

    public static function logoUrl(): string {
        $path = self::brandingPath('SITE_LOGO_URL');
        return asset('public/' . ($path ?? 'images/logo.png'));
    }

    public static function faviconUrl(): string {
        $path = self::brandingPath('SITE_FAVICON_URL');
        return asset('public/' . ($path ?? 'images/favicon.png'));
    }

    /**
     * add/update by tanmay das 05-11-26 / 06-11-26: the logo at the top of emails is the logo uploaded on admin/settings
     * itself (no separate email file); without one, the site's default images/logo.png. Only the size it is shown at is
     * worked out here: it fits within 160x60 and is never enlarged. Returns the public-relative path and that size.
     */
    public static function emailLogo(): array {
        $path = self::brandingPath('SITE_LOGO_URL') ?? 'images/logo.png';
        $size = @getimagesize(public_path($path));
        $scale = $size ? min(160 / $size[0], 60 / $size[1], 1) : 0;

        return [
            'path'   => $path,
            'width'  => $size ? max(1, (int) round($size[0] * $scale)) : 160,
            'height' => $size ? max(1, (int) round($size[1] * $scale)) : 36,
        ];
    }

    public static function secretKeys(): array {
        return [
            'CANLII_KEY',
            'STRIPE_PUBLIC_KEY','STRIPE_SECRET_KEY','STRIPE_WEBHOOK_SECRET',
            'MAIL_PASSWORD','MAIL_USERNAME',
            // add/update by tanmay das 12-12-26: Credibled (criminal record check) secrets, stored encrypted
            'CREDIBLED_API_KEY','CREDIBLED_WEBHOOK_SECRET',
        ];
    }

    /**
     * add/update by tanmay das 12-12-26: Credibled credentials set on admin/settings -> Payments (Stripe), keyed by
     * their services.credibled.* config name. A blank / missing setting falls back to $fallback (the .env value from
     * config/services.php), so .env keeps working on any server where the admin has not saved a value.
     */
    public static function credibledConfig(array $fallback): array {
        $pick = fn (string $key, string $name) => trim((string) self::get($key, '')) !== ''
            ? trim((string) self::get($key))
            : ($fallback[$name] ?? null);

        $env = $pick('CREDIBLED_ENV', 'env');

        return [
            'services.credibled.env'            => in_array($env, ['sandbox', 'production'], true) ? $env : 'sandbox',
            'services.credibled.base_url'       => $pick('CREDIBLED_BASE_URL', 'base_url'),
            'services.credibled.api_key'        => $pick('CREDIBLED_API_KEY', 'api_key'),
            'services.credibled.webhook_secret' => $pick('CREDIBLED_WEBHOOK_SECRET', 'webhook_secret'),
        ];
    }
}
