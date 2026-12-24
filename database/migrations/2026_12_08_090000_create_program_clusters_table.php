<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Klaster Program (docs/prd/feature/16-program-management.md §3.1).
     * Independen terhadap `program_fields` — tidak ada FK antar keduanya (dikonfirmasi §2.2).
     */
    public function up(): void
    {
        Schema::create('program_clusters', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_clusters');
    }
};
