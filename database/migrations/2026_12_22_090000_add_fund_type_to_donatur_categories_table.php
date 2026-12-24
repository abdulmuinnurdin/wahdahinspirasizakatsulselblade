<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kunci tetap Jenis Dana (docs/prd/feature/14-master-donatur.md §17, PRD 22 §4.7). Sistem
     * mencari Zakat / Infaq Terikat / Infaq Tidak Terikat lewat kolom ini, bukan lewat nama,
     * karena admin bisa menambah atau mengganti nama kategori. Tidak bisa diisi dari form/API.
     */
    public function up(): void
    {
        Schema::table('donatur_categories', function (Blueprint $table) {
            $table->string('fund_type', 32)->nullable()->unique()->after('name');
        });

        // Isi untuk data yang sudah ada; DonaturCategorySeeder mengisi instalasi baru.
        foreach (['Zakat' => 'zakat', 'Infaq Terikat' => 'infaq_restricted', 'Infaq Tidak Terikat' => 'infaq_unrestricted'] as $name => $fundType) {
            DB::table('donatur_categories')->where('name', $name)->whereNull('fund_type')->update(['fund_type' => $fundType]);
        }
    }

    public function down(): void
    {
        Schema::table('donatur_categories', function (Blueprint $table) {
            $table->dropUnique(['fund_type']);
            $table->dropColumn('fund_type');
        });
    }
};
