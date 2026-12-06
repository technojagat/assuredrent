<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * add/update by tanmay das 04-12-26: encrypts Inverite usernames / passwords that were saved as plain text before
 * IncomeVerification started encrypting them. Safe to run any number of times: an already-encrypted value is left
 * alone. Run by the 2026_12_04 migration and, because the live server has no SSH, hourly by BackgroundRunner.
 *
 * @return int rows changed
 */
class IncomeVerificationCredentials
{
    public static function encryptExisting(): int
    {
        $changed = 0;

        DB::table('income_verifications')
            ->where(fn ($q) => $q->whereNotNull('username')->orWhereNotNull('password'))
            ->orderBy('id')
            ->chunkById(200, function ($rows) use (&$changed) {
                foreach ($rows as $row) {
                    $update = [];
                    foreach (['username', 'password'] as $col) {
                        $value = $row->{$col};
                        if ($value !== null && $value !== '' && ! self::isEncrypted($value)) {
                            $update[$col] = Crypt::encryptString($value);
                        }
                    }
                    if ($update) {
                        DB::table('income_verifications')->where('id', $row->id)->update($update);
                        $changed++;
                    }
                }
            });

        return $changed;
    }

    private static function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (DecryptException $e) {
            return false;
        }
    }
}
