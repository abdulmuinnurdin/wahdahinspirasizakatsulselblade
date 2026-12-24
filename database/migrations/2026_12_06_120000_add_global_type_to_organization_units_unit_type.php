<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BR-ORG-12 (lihat docs/prd/feature/done/01-master-organization.md): tambah unit_type
     * `global` sebagai root opsional di atas `country` — merepresentasikan organisasi
     * pusat (misal "WIZ Pusat") yang menaungi beberapa country-level branch (misal
     * "WIZ Indonesia", "WIZ Saudi Arabia"). Memakai `Blueprint::enum()->change()` bawaan
     * (native di Laravel 11+ untuk mysql & sqlite, tidak butuh doctrine/dbal) supaya
     * portable lintas driver, bukan raw `ALTER ... MODIFY` yang hanya valid di MySQL.
     * Hanya menambah nilai baru — data existing (`country`/`province`/`city`/`outlet`)
     * tetap kompatibel.
     */
    public function up(): void
    {
        Schema::table('organization_units', function (Blueprint $table) {
            $table->enum('unit_type', ['global', 'country', 'province', 'city', 'outlet'])->change();
        });
    }

    public function down(): void
    {
        Schema::table('organization_units', function (Blueprint $table) {
            $table->enum('unit_type', ['country', 'province', 'city', 'outlet'])->change();
        });
    }
};
