<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Master Bidang Program (PRD Modul Program & SPP). */
    public function up(): void
    {
        Schema::create('program_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_cluster_id')->constrained('program_clusters')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['program_cluster_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_fields');
    }
};
