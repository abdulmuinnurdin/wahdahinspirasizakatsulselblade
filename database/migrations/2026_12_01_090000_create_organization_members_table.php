<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membership Amil (docs/prd/feature/06-membership.md). BR-MEM-01: satu amil maksimal
     * satu membership (unique amil_id). BR-MEM-02/03: TIDAK ADA organization_unit_id atau
     * position_id di sini — itu tanggung jawab Assignment (fitur 07), bukan Membership.
     */
    public function up(): void
    {
        Schema::create('organization_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->unique()->constrained('amils')->restrictOnDelete();
            $table->string('status')->default('active');
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_members');
    }
};
