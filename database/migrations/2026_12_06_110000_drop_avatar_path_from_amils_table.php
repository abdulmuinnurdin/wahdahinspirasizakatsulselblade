<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BR-AMIL-09 update: avatar HANYA ada di sisi User (users.avatar_path) — Amil
     * tidak punya kolom avatar sendiri lagi. "Ganti/hapus avatar Amil" sekarang
     * mengedit avatar user yang terhubung (lihat ProfileAvatarService).
     */
    public function up(): void
    {
        Schema::table('amils', function (Blueprint $table) {
            $table->dropColumn('avatar_path');
        });
    }

    public function down(): void
    {
        Schema::table('amils', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
        });
    }
};
