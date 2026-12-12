<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // null = 2FA nonaktif. Diisi 'totp' atau 'email' saat setup dimulai.
            $table->string('two_factor_method', 10)->nullable()->after('last_active_assignment_id');

            // Mode A (msd-laravel-encrypt): wajib bisa di-decrypt balik untuk jalankan
            // algoritma TOTP tiap verifikasi login. Hanya diisi untuk method 'totp'.
            $table->text('two_factor_secret')->nullable()->after('two_factor_method');

            // null = setup belum dikonfirmasi — TIDAK dianggap 2FA aktif untuk login-challenge
            // walau two_factor_method/secret sudah terisi (setup belum selesai).
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');

            // JSON array hash bcrypt per recovery code (bukan plaintext/encrypted — recovery
            // code tidak pernah perlu ditampilkan ulang, sama alasan users.password 'hashed').
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_confirmed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_method',
                'two_factor_secret',
                'two_factor_confirmed_at',
                'two_factor_recovery_codes',
            ]);
        });
    }
};
