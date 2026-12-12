<?php

namespace App\Support\Credibled;

use JsonException;
use stdClass;

/**
 * add/update by tanmay das 11-12-26: verifies the X-HMAC-Signature header Credibled sends with every webhook.
 *
 * Credibled signs with HMAC-SHA256 (hex digest) using the webhook secret. Their docs indicate the signed string is
 * the parsed payload re-serialized the way Python's json.dumps(data, sort_keys=True) does it (keys sorted
 * recursively, ", " and ": " separators, non-ASCII escaped as \uXXXX, "/" not escaped) rather than the raw body.
 * Because that detail is not confirmed, verify() accepts either form and reports which one matched.
 */
class WebhookSignature
{
    public const MODE_CANONICAL = 'canonical';
    public const MODE_RAW = 'raw';

    /**
     * Returns the matching mode (MODE_CANONICAL or MODE_RAW) when the signature is valid, or null when it is not.
     */
    public static function verify(string $rawBody, ?string $signature, string $secret): ?string
    {
        $signature = self::normalizeSignature($signature);
        if ($signature === null || $secret === '') {
            return null;
        }

        $canonical = self::canonicalFromRaw($rawBody);
        if ($canonical !== null && hash_equals(self::sign($canonical, $secret), $signature)) {
            return self::MODE_CANONICAL;
        }

        if (hash_equals(self::sign($rawBody, $secret), $signature)) {
            return self::MODE_RAW;
        }

        return null;
    }

    public static function sign(string $message, string $secret): string
    {
        return hash_hmac('sha256', $message, $secret);
    }

    /**
     * Python-style canonical form of a JSON body, or null when the body is not valid JSON.
     */
    public static function canonicalFromRaw(string $rawBody): ?string
    {
        try {
            // Objects stay stdClass so an empty object "{}" is not confused with an empty list "[]".
            $data = json_decode($rawBody, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return self::canonicalize($data);
    }

    /**
     * Serializes decoded JSON (objects as stdClass) exactly like Python json.dumps(value, sort_keys=True).
     */
    public static function canonicalize(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if ($value === true) {
            return 'true';
        }
        if ($value === false) {
            return 'false';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            return self::pythonFloat($value);
        }
        if (is_string($value)) {
            return self::pythonString($value);
        }

        if ($value instanceof stdClass || (is_array($value) && !array_is_list($value))) {
            $pairs = [];
            foreach ((array) $value as $key => $item) {
                $pairs[(string) $key] = $item;
            }
            // Byte order of UTF-8 equals code point order, which is how Python sorts str keys.
            uksort($pairs, static fn ($a, $b) => strcmp((string) $a, (string) $b));

            $parts = [];
            foreach ($pairs as $key => $item) {
                $parts[] = self::pythonString((string) $key) . ': ' . self::canonicalize($item);
            }

            return '{' . implode(', ', $parts) . '}';
        }

        if (is_array($value)) {
            return '[' . implode(', ', array_map([self::class, 'canonicalize'], $value)) . ']';
        }

        // Anything else (should not occur for decoded JSON) is serialized as a string.
        return self::pythonString((string) $value);
    }

    /**
     * Python json string encoding with ensure_ascii=True.
     */
    private static function pythonString(string $value): string
    {
        $out = '"';
        $chars = preg_split('//u', $value, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) {
            // Invalid UTF-8 cannot come out of json_decode; fall back to byte-wise handling.
            $chars = str_split($value);
        }

        foreach ($chars as $char) {
            $out .= match ($char) {
                '"' => '\\"',
                '\\' => '\\\\',
                "\n" => '\\n',
                "\r" => '\\r',
                "\t" => '\\t',
                "\x08" => '\\b',
                "\x0C" => '\\f',
                default => self::escapeChar($char),
            };
        }

        return $out . '"';
    }

    private static function escapeChar(string $char): string
    {
        $code = mb_ord($char, 'UTF-8');
        if ($code === false) {
            return $char;
        }
        // Printable ASCII (space to "~") is kept as-is; everything else becomes \uXXXX, like Python.
        if ($code >= 0x20 && $code <= 0x7E) {
            return $char;
        }
        if ($code > 0xFFFF) {
            $code -= 0x10000;
            return sprintf('\\u%04x\\u%04x', 0xD800 | ($code >> 10), 0xDC00 | ($code & 0x3FF));
        }

        return sprintf('\\u%04x', $code);
    }

    /**
     * Python float repr(): shortest round-trip digits, scientific notation below 1e-4 or from 1e16 up.
     */
    private static function pythonFloat(float $value): string
    {
        if (is_nan($value)) {
            return 'NaN';
        }
        if (is_infinite($value)) {
            return $value > 0 ? 'Infinity' : '-Infinity';
        }
        if ($value == 0.0) {
            return fdiv(1, $value) < 0 ? '-0.0' : '0.0';
        }

        $sign = $value < 0 ? '-' : '';
        $abs = abs($value);

        // Shortest digit string that converts back to the same double.
        $formatted = '';
        for ($precision = 0; $precision <= 16; $precision++) {
            $formatted = sprintf('%.' . $precision . 'e', $abs);
            if ((float) $formatted === $abs) {
                break;
            }
        }

        [$mantissa, $exponent] = explode('e', $formatted);
        $digits = rtrim(str_replace('.', '', $mantissa), '0');
        if ($digits === '') {
            $digits = '0';
        }
        $exp = (int) $exponent;
        $decpt = $exp + 1; // position of the decimal point relative to the start of $digits

        if ($decpt > 16 || $decpt < -3) {
            $mant = strlen($digits) > 1 ? $digits[0] . '.' . substr($digits, 1) : $digits;
            return $sign . $mant . 'e' . ($exp < 0 ? '-' : '+') . sprintf('%02d', abs($exp));
        }

        if ($decpt <= 0) {
            return $sign . '0.' . str_repeat('0', -$decpt) . $digits;
        }

        if ($decpt >= strlen($digits)) {
            return $sign . $digits . str_repeat('0', $decpt - strlen($digits)) . '.0';
        }

        return $sign . substr($digits, 0, $decpt) . '.' . substr($digits, $decpt);
    }

    /**
     * Lower-cased hex digest from the header, tolerating an optional "sha256=" prefix and whitespace.
     */
    private static function normalizeSignature(?string $signature): ?string
    {
        if ($signature === null) {
            return null;
        }
        $signature = strtolower(trim($signature));
        if (str_starts_with($signature, 'sha256=')) {
            $signature = substr($signature, 7);
        }

        return $signature === '' ? null : $signature;
    }
}
