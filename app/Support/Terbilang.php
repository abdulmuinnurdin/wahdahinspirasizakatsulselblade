<?php

namespace App\Support;

/**
 * Nominal rupiah dalam huruf bahasa Indonesia untuk kwitansi (docs/prd/feature/22-penghimpunan-transaksi.md
 * §15 CR-C-06/09). Sengaja selalu bahasa Indonesia: kwitansi adalah dokumen resmi, tidak mengikuti
 * bahasa user yang mencetak.
 *
 * Nominal dibaca sebagai string desimal ("150000.50"), bukan float, supaya sen tidak bergeser.
 */
class Terbilang
{
    private const BASE = [
        '', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas',
    ];

    /** Contoh: "150000.50" -> "Seratus lima puluh ribu rupiah lima puluh sen". */
    public static function rupiah(int|float|string $amount): string
    {
        $value = is_string($amount) ? trim($amount) : number_format((float) $amount, 2, '.', '');
        $negative = str_starts_with($value, '-');
        [$integer, $fraction] = array_pad(explode('.', ltrim($value, '-+')), 2, '0');

        $rupiah = (int) $integer;
        $sen = (int) str_pad(substr($fraction, 0, 2), 2, '0');

        $text = ($rupiah === 0 ? 'nol' : self::words($rupiah)).' rupiah';

        if ($sen > 0) {
            $text .= ' '.self::words($sen).' sen';
        }

        if ($negative) {
            $text = 'minus '.$text;
        }

        return ucfirst($text);
    }

    /**
     * Mengeja bilangan secara rekursif. Nilai 0 menghasilkan string kosong supaya sisa bagi nol
     * tidak ikut dieja.
     */
    private static function words(int $number): string
    {
        $text = match (true) {
            $number < 12 => self::BASE[$number],
            $number < 20 => self::words($number - 10).' belas',
            $number < 100 => self::words(intdiv($number, 10)).' puluh '.self::words($number % 10),
            $number < 200 => 'seratus '.self::words($number - 100),
            $number < 1_000 => self::words(intdiv($number, 100)).' ratus '.self::words($number % 100),
            $number < 2_000 => 'seribu '.self::words($number - 1_000),
            $number < 1_000_000 => self::words(intdiv($number, 1_000)).' ribu '.self::words($number % 1_000),
            $number < 1_000_000_000 => self::words(intdiv($number, 1_000_000)).' juta '.self::words($number % 1_000_000),
            $number < 1_000_000_000_000 => self::words(intdiv($number, 1_000_000_000)).' miliar '.self::words($number % 1_000_000_000),
            default => self::words(intdiv($number, 1_000_000_000_000)).' triliun '.self::words($number % 1_000_000_000_000),
        };

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }
}
