<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Filter tanggal Audit Trail (docs/prd/feature/09-audit-trail.md §25 D-15): tanggal `Y-m-d` dari user
 * dibaca sebagai tanggal lokal (config `api-format.timezone`, WITA, sama dengan
 * `created_at_formatted`), lalu diubah ke rentang waktu penyimpanan (`app.timezone`). Tanpa
 * whereDate(), supaya baris pukul 23:30 WITA masuk tanggal hari itu dan index kolom tetap terpakai.
 * Dipakai bersama tab Aktivitas User dan Perubahan Data.
 */
final class LocalDateRange
{
    /**
     * Memfilter kolom waktu berdasarkan tanggal lokal (`api-format.timezone`), dikonversi ke zona
     * waktu penyimpanan. Tanggal akhir ikut termasuk.
     *
     * @param  Builder<Model>  $query
     */
    public static function apply(Builder $query, ?string $from, ?string $to, string $column = 'created_at'): void
    {
        $timezone = config('api-format.timezone');
        $storage = config('app.timezone');

        if (filled($from)) {
            $query->where($column, '>=', CarbonImmutable::parse($from, $timezone)->startOfDay()->setTimezone($storage));
        }

        if (filled($to)) {
            $query->where($column, '<', CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->setTimezone($storage));
        }
    }
}
