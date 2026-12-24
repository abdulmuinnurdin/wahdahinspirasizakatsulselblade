<?php

namespace App\Http\Services;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Nomor Transaksi Penghimpunan `TRX-YYYYMM-000001` (docs/prd/feature/22-penghimpunan-transaksi.md
 * BR-PHM-20): urutan global, reset tiap bulan. Counter per bulan di-lock (lockForUpdate),
 * bukan MAX()+1, supaya dua pencatatan bersamaan tidak mendapat nomor sama
 * (skill msd-laravel-row-locking). WAJIB dipanggil di dalam DB transaction pemanggil.
 */
class DonationTransactionNumberService
{
    /**
     * Nomor transaksi berikutnya, format `TRX-YYYYMM-000001`, berurutan per bulan. Wajib dipanggil
     * di dalam transaction karena mengandalkan lockForUpdate.
     */
    public function next(?DateTimeInterface $at = null): string
    {
        $period = ($at ? Carbon::instance($at) : now())->format('Ym');

        // Baris bulan baru dibuat aman terhadap race (insertOrIgnore di atas primary key).
        DB::table('donation_transaction_counters')->insertOrIgnore([
            'period' => $period, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $current = (int) DB::table('donation_transaction_counters')
            ->where('period', $period)
            ->lockForUpdate()
            ->value('last_number');

        $next = $current + 1;

        DB::table('donation_transaction_counters')
            ->where('period', $period)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return 'TRX-'.$period.'-'.Str::padLeft((string) $next, 6, '0');
    }
}
