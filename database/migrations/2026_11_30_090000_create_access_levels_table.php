<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master level cakupan akses (PRD fitur 03 §3): ALL, COUNTRY, PROVINCE, LOCAL.
     * Seed data diisi lewat AccessLevelSeeder, bukan hardcode enum di kolom.
     */
    public function up(): void
    {
        Schema::create('access_levels', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_levels');
    }
};
