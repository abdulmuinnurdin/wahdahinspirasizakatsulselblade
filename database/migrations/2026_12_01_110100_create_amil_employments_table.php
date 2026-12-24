<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat hubungan kerja Amil (docs/prd/feature/08-employment.md). BR-EMP-06: maksimal 1
     * employment AKTIF per amil — divalidasi di service layer (MySQL tidak dukung partial
     * unique index bersyarat status=active, sama pola dengan amil_assignments BR-ASG-03/04).
     */
    public function up(): void
    {
        Schema::create('amil_employments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->foreignId('employment_type_id')->constrained('employment_types')->restrictOnDelete();
            $table->string('status')->default('active');
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->string('contract_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['amil_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_employments');
    }
};
