<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu Kategori Donatur per Program (docs/prd/feature/16-program-management.md §14, OQ-DNT-18).
     * Nullable di database karena Program lama belum punya kategori (AC-PRG-19); form
     * create/update tetap mewajibkannya (BR-PRG-15).
     */
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('donatur_category_id')->nullable()->after('field_id')
                ->constrained('donatur_categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('donatur_category_id');
        });
    }
};
