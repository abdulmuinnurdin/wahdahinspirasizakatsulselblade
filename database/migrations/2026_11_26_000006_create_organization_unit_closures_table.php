<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Closure table ancestor-descendant (termasuk self-row depth 0), ERD.md baris 19-20, 61.
     */
    public function up(): void
    {
        Schema::create('organization_unit_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ancestor_id')->constrained('organization_units')->cascadeOnDelete();
            $table->foreignId('descendant_id')->constrained('organization_units')->cascadeOnDelete();
            $table->unsignedInteger('depth');
            $table->timestamps();

            $table->unique(['ancestor_id', 'descendant_id']);
            $table->index('descendant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_unit_closures');
    }
};
