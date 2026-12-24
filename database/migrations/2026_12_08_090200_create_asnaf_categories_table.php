<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Kategori Asnaf (docs/prd/feature/16-program-management.md §3.3).
     * Diseed 8 asnaf lewat AsnafCategorySeeder, tapi tetap bisa dikelola admin (is_active).
     */
    public function up(): void
    {
        Schema::create('asnaf_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asnaf_categories');
    }
};
