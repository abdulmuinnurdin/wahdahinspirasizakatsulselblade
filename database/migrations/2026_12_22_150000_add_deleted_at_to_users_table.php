<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soft delete User (docs/prd/feature/09-audit-trail.md §25 D-03, ADR 0001). Index unik
 * `users.email` sengaja TIDAK diubah: tetap mencakup user terhapus, sehingga email
 * Akun Terhapus tidak bisa dipakai lagi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
