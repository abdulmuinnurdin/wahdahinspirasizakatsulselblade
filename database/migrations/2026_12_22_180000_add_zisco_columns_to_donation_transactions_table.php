<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom Transaksi Zisco (docs/prd/feature/22-penghimpunan-transaksi.md §4.5, BR-PHM-14/16/28):
     * Pundi/Kotak sumber dan jadwal penjemputannya. Hanya diisi untuk `source = zisco`.
     * `pickup_schedule_id` sengaja tidak unique: transaksi koreksi (BR-PHM-28) memakai jadwal
     * yang sama. Kolom nullable baru tanpa default, aman untuk tabel yang sudah berisi.
     */
    public function up(): void
    {
        Schema::table('donation_transactions', function (Blueprint $table) {
            $table->foreignId('zisco_container_id')->nullable()->after('donatur_id')
                ->constrained('zisco_containers')->restrictOnDelete();
            $table->foreignId('pickup_schedule_id')->nullable()->after('zisco_container_id')
                ->constrained('pickup_schedules')->restrictOnDelete();

            // History Pundi/Kotak (FR-PHM-03/04) membaca transaksi per container urut tanggal.
            $table->index(['zisco_container_id', 'received_date']);
        });
    }

    public function down(): void
    {
        Schema::table('donation_transactions', function (Blueprint $table) {
            $table->dropForeign(['pickup_schedule_id']);
            $table->dropForeign(['zisco_container_id']);
            $table->dropIndex(['zisco_container_id', 'received_date']);
            $table->dropColumn(['pickup_schedule_id', 'zisco_container_id']);
        });
    }
};
