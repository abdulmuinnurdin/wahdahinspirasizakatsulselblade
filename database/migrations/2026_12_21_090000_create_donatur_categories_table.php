<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Kategori Donatur (docs/prd/feature/14-master-donatur.md §16.3): Zakat, Infaq Tidak
     * Terikat, Infaq Terikat (DonaturCategorySeeder). Tanpa delete, hanya is_active (BR-DNT-15).
     */
    public function up(): void
    {
        Schema::create('donatur_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donatur_categories');
    }
};
