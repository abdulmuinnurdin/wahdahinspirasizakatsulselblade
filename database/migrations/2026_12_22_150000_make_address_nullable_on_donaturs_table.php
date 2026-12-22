<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * PRD 22 FR-PHM-06 (Tambah Donatur cepat): modal hanya berisi nama, no HP, jenis,
     * Kategori, dan outlet — tanpa alamat. Kolom `address` dilonggarkan jadi nullable;
     * form Add/Edit Donatur lengkap (PRD 14) tetap mewajibkan alamat di FormRequest-nya.
     */
    public function up(): void
    {
        Schema::table('donaturs', function (Blueprint $table) {
            $table->text('address')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('donaturs')->whereNull('address')->update(['address' => '']);

        Schema::table('donaturs', function (Blueprint $table) {
            $table->text('address')->nullable(false)->change();
        });
    }
};
