<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * OQ-LGN-03 (docs/prd/Fix/PRD-Login.md): User kini implements MustVerifyEmail dan route
 * portal memakai middleware `verified`. Akun yang sudah ada sebelum aturan ini dibuat
 * oleh admin (bukan self-register) dan sudah dipakai di produksi — tanpa backfill,
 * SEMUA user lama langsung terkunci di halaman verification.notice.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    /**
     * Tidak di-revert: tidak ada penanda baris mana yang hasil backfill vs memang sudah
     * terverifikasi, jadi set null massal justru mengunci user yang sah.
     */
    public function down(): void
    {
        //
    }
};
