<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catatan kehadiran harian (docs/prd/feature/11-attendance.md §3), tertaut ke
     * amil_assignments (bukan langsung amil) karena satu amil bisa punya >1 assignment
     * aktif. BR-ATT-04: maksimal 1 record per assignment per tanggal.
     */
    public function up(): void
    {
        Schema::create('amil_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_assignment_id')->constrained('amil_assignments')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->string('status');
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['amil_assignment_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_attendances');
    }
};
