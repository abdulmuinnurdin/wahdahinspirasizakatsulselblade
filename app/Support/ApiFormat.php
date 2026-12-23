<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Standar teks siap tampil untuk field `*_formatted` di response API.
 * Nilai mentah tetap dikirim di field aslinya. Nama bulan mengikuti locale
 * request (bahasa pilihan user, diset middleware SetLocale).
 */
final class ApiFormat
{
    /** Contoh: "15 Desember 2026" (id) / "15 December 2026" (en). */
    public static function date(DateTimeInterface|string|null $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $date = CarbonImmutable::parse($value);

        // Tepat tengah malam = tanggal tanpa jam, jadi tidak boleh bergeser hari.
        if (! $date->isStartOfDay()) {
            $date = $date->setTimezone(config('api-format.timezone'));
        }

        return $date->locale(app()->getLocale())->translatedFormat('j F Y');
    }

    /** Contoh: "15 Desember 2026, 15:12" (id) / "15 December 2026, 15:12" (en). */
    public static function datetime(DateTimeInterface|string|null $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        return CarbonImmutable::parse($value)
            ->setTimezone(config('api-format.timezone'))
            ->locale(app()->getLocale())
            ->translatedFormat('j F Y, H:i');
    }

    /** Contoh: "Rp. 5.000,-"; sen hanya tampil kalau ada: "Rp. 5.000,50". */
    public static function rupiah(int|float|string|null $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $amount = round((float) $value, 2);
        $formatted = number_format(abs($amount), 2, ',', '.');

        if (str_ends_with($formatted, ',00')) {
            $formatted = substr($formatted, 0, -2).'-';
        }

        return ($amount < 0 ? '-' : '').'Rp. '.$formatted;
    }
}
