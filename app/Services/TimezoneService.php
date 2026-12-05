<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Central place for timezone resolution/formatting used across the property
 * create/edit/show flows (landlord, admin, tenant views). Methods are static
 * since this is stateless and needs to be callable from Eloquent accessors
 * (Property::getAvailableFromDisplayAttribute etc.) as well as controllers.
 * add/update by tanmay das 18-07-26
 */
class TimezoneService
{
    /**
     * Canadian province -> primary IANA timezone. Provinces that technically
     * span more than one zone (e.g. NW Ontario, BC's Rockies pocket) are
     * mapped to their majority zone; this is an approximation, not a
     * per-city lookup.
     */
    private const PROVINCE_TIMEZONES = [
        'Alberta'                    => 'America/Edmonton',
        'British Columbia'           => 'America/Vancouver',
        'Manitoba'                   => 'America/Winnipeg',
        'New Brunswick'              => 'America/Moncton',
        'Newfoundland and Labrador'  => 'America/St_Johns',
        'Nova Scotia'                => 'America/Halifax',
        'Northwest Territories'      => 'America/Yellowknife',
        'Nunavut'                    => 'America/Iqaluit',
        'Ontario'                    => 'America/Toronto',
        'Prince Edward Island'       => 'America/Halifax',
        'Quebec'                     => 'America/Toronto',
        'Québec'                     => 'America/Toronto',
        'Saskatchewan'               => 'America/Regina',
        'Yukon'                      => 'America/Whitehorse',
    ];

    private const PROVINCE_ABBREVIATIONS = [
        'Alberta'                    => 'AB',
        'British Columbia'           => 'BC',
        'Manitoba'                   => 'MB',
        'New Brunswick'              => 'NB',
        'Newfoundland and Labrador'  => 'NL',
        'Nova Scotia'                => 'NS',
        'Northwest Territories'      => 'NT',
        'Nunavut'                    => 'NU',
        'Ontario'                    => 'ON',
        'Prince Edward Island'       => 'PE',
        'Quebec'                     => 'QC',
        'Québec'                     => 'QC',
        'Saskatchewan'               => 'SK',
        'Yukon'                      => 'YT',
    ];

    /**
     * Legacy IANA aliases some OS/browser combinations still report (pre-2001
     * city renames etc.), normalized to their canonical zone for a cleaner
     * stored value.
     */
    private const TIMEZONE_ALIASES = [
        'Asia/Calcutta'  => 'Asia/Kolkata',
        'Asia/Bombay'    => 'Asia/Kolkata',
        'Asia/Rangoon'   => 'Asia/Yangon',
        'Asia/Saigon'    => 'Asia/Ho_Chi_Minh',
        'Asia/Katmandu'  => 'Asia/Kathmandu',
    ];

    /**
     * IANA timezone a Canadian province's properties should be interpreted/
     * displayed in.
     */
    public static function timezoneForProvince(?string $province): string
    {
        $tz = self::lookupProvince(self::PROVINCE_TIMEZONES, $province);

        return $tz ?? config('app.timezone');
    }

    public static function provinceAbbreviation(?string $province): ?string
    {
        return self::lookupProvince(self::PROVINCE_ABBREVIATIONS, $province);
    }

    /**
     * Province values reach us as free text from several places (properties
     * store a typed province name, users store whatever the address lookup
     * returned), so match case-insensitively and accept the two-letter code
     * as well as the full name. add/update by tanmay das 20-08-26
     */
    private static function lookupProvince(array $map, ?string $province): ?string
    {
        $key = trim((string) $province);

        if ($key === '') {
            return null;
        }

        if (isset($map[$key])) {
            return $map[$key];
        }

        foreach ($map as $name => $value) {
            if (mb_strtolower($name) === mb_strtolower($key)) {
                return $value;
            }
        }

        if (mb_strlen($key) === 2) {
            $code = mb_strtoupper($key);

            foreach (self::PROVINCE_ABBREVIATIONS as $name => $abbr) {
                if ($abbr === $code && isset($map[$name])) {
                    return $map[$name];
                }
            }
        }

        return null;
    }

    /**
     * Normalize a legacy/alias IANA identifier to its canonical form.
     * Unknown identifiers are returned unchanged.
     */
    public static function normalize(string $tz): string
    {
        return self::TIMEZONE_ALIASES[$tz] ?? $tz;
    }

    /**
     * timezone_identifiers_list() only returns canonical zones by default and
     * rejects valid-but-legacy identifiers a browser can still report (e.g.
     * "Asia/Calcutta"), so validate directly against DateTimeZone instead.
     */
    public static function isValid(string $tz): bool
    {
        try {
            new \DateTimeZone($tz);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * The visitor's real browser IANA timezone. Prefers the given request
     * field (a hidden input stamped client-side via Intl.DateTimeFormat),
     * falls back to the site-wide client_timezone cookie (stamped on every
     * page load by layouts.admin) if the field didn't arrive, falls back to
     * the app's configured timezone as a last resort.
     */
    /**
     * add/update by tanmay das 27-10-26: like resolveRequestTimezone(), but null instead of the app zone when no
     * valid browser zone arrived - for values that are only stored as a record (registration, profile submission),
     * so the display can fall back to something better (the user's province) rather than a fixed "EST".
     */
    public static function postedTimezone(Request $request, string $fieldName = 'submission_tz'): ?string
    {
        $tz = self::normalize((string) ($request->input($fieldName) ?: $request->cookie('client_timezone')));

        return ($tz !== '' && self::isValid($tz)) ? $tz : null;
    }

    public static function resolveRequestTimezone(Request $request, string $fieldName = 'available_from_tz'): string
    {
        $tz = $request->input($fieldName) ?: $request->cookie('client_timezone');
        $tz = self::normalize((string) $tz);

        if (!$tz || !self::isValid($tz)) {
            $tz = config('app.timezone');
        }

        return $tz;
    }

    /**
     * Parse a date string (e.g. from a plain <input type="date">, no time
     * component) as the start of that day in the given timezone, then
     * normalize it to the app's configured timezone so it reads back
     * correctly (Eloquent has no idea the value was ever anything other
     * than app-timezone wall-clock time).
     */
    public static function parseDateInTimezone(string $dateString, string $timezone, string $format = 'Y-m-d'): Carbon
    {
        return Carbon::createFromFormat($format, $dateString, $timezone)
            ->startOfDay()
            ->setTimezone(config('app.timezone'));
    }

    /**
     * Best-effort city label pulled from an IANA identifier (e.g.
     * "America/St_Johns" -> "St Johns"), used when there's no explicit
     * city on hand (e.g. a landlord's own submission timezone).
     */
    public static function cityFromTimezone(string $timezone): string
    {
        $parts = explode('/', $timezone);

        return str_replace('_', ' ', end($parts));
    }

    /**
     * "10:02 a.m. Tuesday, July 7, 2026 (EDT), Time in Toronto, ON"
     */
    public static function formatLocalDateTime(Carbon $dt, string $timezone, ?string $locationLabel = null): string
    {
        $local = $dt->clone()->setTimezone($timezone);
        $time  = str_replace(['am', 'pm'], ['A.M.', 'P.M.'], $local->format('g:i a'));

        $formatted = "{$time} {$local->format('l, F j, Y')} ({$local->format('T')})";

        return $locationLabel ? "{$formatted}, Time in {$locationLabel}" : $formatted;
    }
}
