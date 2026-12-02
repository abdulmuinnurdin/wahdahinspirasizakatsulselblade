<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Access Scope (PRD fitur 03 §3-4): SATU-SATUNYA mekanisme scoping Organization Unit
     * di proyek ini (role tetap global, lihat BR-RBAC-03). Validasi level vs unit_type
     * (BR-ACC-05–07, mis. COUNTRY harus menunjuk unit_type=country) dilakukan di service
     * layer, bukan FK/enum DB — pola yang sama dipakai organization_units (parent-child).
     */
    public function up(): void
    {
        Schema::create('user_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('access_level_id')->constrained('access_levels')->restrictOnDelete();
            $table->foreignId('organization_unit_id')->nullable()->constrained('organization_units')->restrictOnDelete();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_accesses');
    }
};
