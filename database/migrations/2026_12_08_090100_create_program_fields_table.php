<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Bidang Program (docs/prd/feature/16-program-management.md §3.2).
     * Independen terhadap `program_clusters` — TIDAK ada FK ke cluster (dikonfirmasi §2.2,
     * beda dari pola occupation/business_field yang dependent).
     */
    public function up(): void
    {
        Schema::create('program_fields', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_fields');
    }
};
