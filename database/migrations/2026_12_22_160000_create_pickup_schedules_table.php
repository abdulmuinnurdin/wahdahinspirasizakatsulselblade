<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadwal Penjemputan beserta hasilnya (docs/prd/feature/22-penghimpunan-transaksi.md §4.4,
     * BR-PHM-09..15). Status Terlambat tidak disimpan: dihitung dari `scheduled` +
     * `scheduled_date < hari ini`.
     *
     * BR-PHM-12 (satu jadwal `scheduled` per Pundi/Kotak) dijaga dua lapis: service mengunci
     * baris Pundi/Kotak (lockForUpdate) sebelum membuat jadwal, dan kolom generated `open_slot`
     * (1 bila `scheduled`, NULL selain itu) ber-unique index bersama `zisco_container_id`.
     * NULL tidak dianggap duplikat, jadi jadwal selesai/ditunda tidak terhitung.
     */
    public function up(): void
    {
        Schema::create('pickup_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zisco_container_id')->constrained('zisco_containers')->restrictOnDelete();
            $table->date('scheduled_date');
            // Petugas Penjemputan, kosong sampai jadwal dibagi.
            $table->foreignId('amil_id')->nullable()->constrained('amils')->restrictOnDelete();
            $table->string('origin', 16);
            $table->string('status', 16)->default('scheduled');
            $table->unsignedTinyInteger('open_slot')->nullable()
                ->storedAs("CASE WHEN status = 'scheduled' THEN 1 ELSE NULL END");

            // Hasil penjemputan (dicatat ticket 10).
            $table->timestamp('completed_at')->nullable();
            $table->decimal('collected_amount', 15, 2)->nullable();
            $table->foreignId('collected_by_amil_id')->nullable()->constrained('amils')->restrictOnDelete();
            $table->foreignId('donation_transaction_id')->nullable()->constrained('donation_transactions')->restrictOnDelete();

            // Penundaan: alasan dari petugas, atau kunci alasan sistem (Pundi/Kotak ditarik, BR-PHM-07).
            $table->text('postponed_reason')->nullable();
            $table->foreignId('rescheduled_schedule_id')->nullable()->constrained('pickup_schedules')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['zisco_container_id', 'open_slot'], 'pickup_schedules_one_open_per_container');
            $table->index(['status', 'scheduled_date']);
            $table->index(['amil_id', 'status', 'scheduled_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pickup_schedules');
    }
};
