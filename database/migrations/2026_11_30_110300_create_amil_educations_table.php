<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Riwayat pendidikan Amil (docs/prd/feature/05), diklasifikasi education_levels (fitur 04). */
    public function up(): void
    {
        Schema::create('amil_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->foreignId('education_level_id')->constrained('education_levels')->restrictOnDelete();
            $table->string('institution_name');
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_educations');
    }
};
