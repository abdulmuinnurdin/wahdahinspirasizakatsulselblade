<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Pekerjaan Donatur (docs/prd/feature/14-master-donatur.md §3.1b, OQ-DNT-11).
     * `is_entrepreneur` dipakai BR-DNT-09 untuk mewajibkan `business_field_id` di form Donatur.
     */
    public function up(): void
    {
        Schema::create('occupations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_entrepreneur')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('occupations');
    }
};
