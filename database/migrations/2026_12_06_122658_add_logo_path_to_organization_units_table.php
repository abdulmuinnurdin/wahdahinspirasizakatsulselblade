<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Logo organisasi OPSIONAL (bukan required), satu file per unit. Hanya kolom path
     * disimpan — disk & mime ikut config('upload.categories.image') seperti users.avatar_path
     * (lihat App\Models\User::avatarUrl()), bukan kolom disk/mime/size terpisah.
     */
    public function up(): void
    {
        Schema::table('organization_units', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('organization_units', function (Blueprint $table) {
            $table->dropColumn('logo_path');
        });
    }
};
