<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Token URL halaman Blade admin (msd-laravel-url §2.1) — primary key tidak pernah tampil
 * mentah di address bar. IV random: token berbeda tiap encode untuk ID yang sama (sengaja).
 */
final class EncryptedId
{
    public static function encode(int|string $id): string
    {
        return Crypt::encryptString((string) $id);
    }

    /** @throws DecryptException kalau token tidak valid/tamper */
    public static function decode(string $token): int|string
    {
        $value = Crypt::decryptString($token);

        return is_numeric($value) ? (int) $value : $value;
    }
}
