<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * OQ-ASG-04/OQ-EMP-02: NULLABLE, tidak wajib (keputusan sementara mengikuti desain awal
     * PRD1 §5.2 — assignment TIDAK HARUS terkait employment aktif). Bisa direvisi jadi
     * NOT NULL di migration terpisah kalau pemilik produk memutuskan wajib di kemudian hari.
     */
    public function up(): void
    {
        Schema::table('amil_assignments', function (Blueprint $table) {
            $table->foreignId('amil_employment_id')->nullable()
                ->after('position_id')
                ->constrained('amil_employments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('amil_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('amil_employment_id');
        });
    }
};
