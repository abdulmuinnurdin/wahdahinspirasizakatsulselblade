<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kategori milik Donatur (docs/prd/feature/14-master-donatur.md §16.3), many-to-many.
     * Primary key komposit = satu kategori hanya sekali per Donatur (BR-DNT-18); auto-add
     * dari transaksi memakai insertOrIgnore di atas key ini (BR-DNT-20).
     * restrictOnDelete pada kategori: master tidak punya hard-delete (BR-DNT-15).
     */
    public function up(): void
    {
        Schema::create('donatur_donatur_category', function (Blueprint $table) {
            $table->foreignId('donatur_id')->constrained('donaturs')->cascadeOnDelete();
            $table->foreignId('donatur_category_id')->constrained('donatur_categories')->restrictOnDelete();
            $table->string('source', 20); // manual | transaction
            $table->timestamp('added_at');

            $table->primary(['donatur_id', 'donatur_category_id']);
            $table->index('donatur_category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donatur_donatur_category');
    }
};
