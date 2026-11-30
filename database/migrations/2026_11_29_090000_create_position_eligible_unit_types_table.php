<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_eligible_unit_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('position_id')->constrained('positions')->cascadeOnDelete();
            $table->string('unit_type');
            $table->timestamps();

            $table->unique(['position_id', 'unit_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('position_eligible_unit_types');
    }
};
