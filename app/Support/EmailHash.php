<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

/**
 * HMAC-SHA256 email ternormalisasi (trim + lowercase) — pengganti alamat email di log dan
 * audit (BR-ACT-05 revisi, docs/prd/feature/09-audit-trail.md §25 D-01). Percobaan ke alamat
 * yang sama tetap bisa dikelompokkan tanpa alamatnya tersimpan.
 *
 * Kunci dari config('audit.hash_key') ← env AUDIT_HASH_KEY, sengaja BUKAN APP_KEY. Kalau
 * kunci kosong, fail safe: tidak ada hash sama sekali (null) dan satu peringatan ke channel
 * `urgent` per proses — tanpa kunci, hash email polos bisa dibalik lewat tebakan kamus.
 */
final class EmailHash
{
    private static bool $missingKeyReported = false;

    /**
     * HMAC email yang sudah dinormalisasi, atau null kalau email kosong atau AUDIT_HASH_KEY belum
     * diisi.
     */
    public static function make(?string $email): ?string
    {
        $normalized = self::normalize($email);

        if ($normalized === null) {
            return null;
        }

        $key = (string) config('audit.hash_key');

        if ($key === '') {
            self::reportMissingKey();

            return null;
        }

        return hash_hmac('sha256', $normalized, $key);
    }

    public static function normalize(?string $email): ?string
    {
        $normalized = mb_strtolower(trim((string) $email));

        return $normalized === '' ? null : $normalized;
    }

    /** Mencatat AUDIT_HASH_KEY yang kosong, cukup sekali per proses. */
    private static function reportMissingKey(): void
    {
        if (self::$missingKeyReported) {
            return;
        }

        self::$missingKeyReported = true;
        $traceId = TraceId::current();

        Log::channel('urgent')->error(
            '[EmailHash] => MAKE => '.$traceId.' => reportMissingKey : AUDIT_HASH_KEY kosong, email_hash tidak dicatat',
            ['trace_id' => $traceId, 'source' => 'auth', 'detail' => 'Isi AUDIT_HASH_KEY di .env lalu config:clear']
        );
    }

    /** Untuk test: izinkan peringatan kunci kosong muncul lagi. */
    public static function resetMissingKeyReport(): void
    {
        self::$missingKeyReported = false;
    }
}
