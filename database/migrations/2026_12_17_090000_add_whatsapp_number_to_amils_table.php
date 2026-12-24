<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Target penerima notifikasi WhatsApp (docs/prd/feature/13-whatsapp-notification-infrastructure.md
 * §2, OQ-WA-04). Disimpan ternormalisasi `62xxx` lalu dienkripsi (msd-laravel-encrypt Mode A,
 * cast `encrypted`) — kolom ciphertext WAJIB `text`. Tanpa kolom hash blind-index karena nomor
 * ini tidak pernah dicari/di-UNIQUE, hanya dibaca saat kirim notifikasi. Nullable: Amil lama
 * belum punya nomor WA.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('amils', function (Blueprint $table) {
            $table->text('whatsapp_number')->nullable()->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('amils', function (Blueprint $table) {
            $table->dropColumn('whatsapp_number');
        });
    }
};
