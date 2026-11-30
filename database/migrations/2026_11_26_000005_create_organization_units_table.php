<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Skema minimal sesuai PRD1 §4.3 + ERD.md (catatan model organisasi, baris 66):
     * organization_units dipetakan ke tepat satu entitas geografi sesuai unit_type.
     * Validasi kesesuaian tipe-parent-geografi dilakukan di service layer, bukan hanya FK.
     *
     * ASUMSI: `code` tidak diberi unique constraint di migration ini karena keunikan
     * (global vs per unit_type vs per parent) belum diputuskan — lihat OQ-ORG-03
     * pada 00PRD/features/01-master-organization.md.
     */
    public function up(): void
    {
        Schema::create('organization_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('organization_units')->restrictOnDelete();
            $table->enum('unit_type', ['country', 'province', 'city', 'outlet']);
            $table->string('code')->nullable();
            $table->string('name');
            $table->foreignId('country_id')->nullable()->constrained('countries')->restrictOnDelete();
            $table->foreignId('province_id')->nullable()->constrained('provinces')->restrictOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('cities')->restrictOnDelete();
            $table->foreignId('outlet_id')->nullable()->constrained('outlets')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('code');
            $table->index('unit_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_units');
    }
};
