<?php

namespace App\Support;

/**
 * Normalisasi nomor WhatsApp Indonesia (OQ-WA-04): input boleh `08xxx`, `+62xxx`, atau
 * `62xxx` (spasi, titik, tanda hubung, dan kurung diabaikan) dan selalu disimpan/dikirim
 * dalam bentuk digit saja berawalan `62` — satu bentuk kanonik untuk DB dan microservice.
 */
final class WhatsappNumber
{
    /** Nomor HP Indonesia: 62 + 8 + 7-11 digit (setara 08xx 10-13 digit). */
    private const PATTERN = '/^628\d{7,11}$/';

    /**
     * Mengubah nomor Indonesia ke format 62xxx, atau null kalau tidak valid atau bukan nomor
     * Indonesia.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '' || preg_match('/[^\d\s().+\-]/', $value)) {
            return null;
        }

        $hasPlus = str_starts_with($value, '+');
        $digits = (string) preg_replace('/\D/', '', $value);

        if ($hasPlus && ! str_starts_with($digits, '62')) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return preg_match(self::PATTERN, $digits) ? $digits : null;
    }

    public static function isValid(?string $value): bool
    {
        return self::normalize($value) !== null;
    }

    /** Untuk log (msd-laravel-logging: jangan tulis PII mentah) — `6281234567890` → `62812****7890`. */
    public static function mask(string $value): string
    {
        $digits = (string) preg_replace('/\D/', '', $value);

        if (strlen($digits) <= 9) {
            return str_repeat('*', strlen($digits));
        }

        return substr($digits, 0, 5).str_repeat('*', strlen($digits) - 9).substr($digits, -4);
    }
}
