<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * add/update by tanmay das 04-12-26: like Laravel's 'encrypted' cast, but a value saved before encryption was
 * switched on (still plain text) is returned as it is instead of throwing. New values are always encrypted.
 */
class EncryptedOrPlain implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes)
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException $e) {
            return $value;
        }
    }

    public function set($model, string $key, $value, array $attributes)
    {
        return ($value === null || $value === '') ? $value : Crypt::encryptString((string) $value);
    }
}
