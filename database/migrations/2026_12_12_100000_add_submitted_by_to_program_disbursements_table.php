<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaju SPP (docs/prd/feature/16-program-management.md §3.9): dibutuhkan untuk jejak audit
 * dan untuk mengecualikan pengaju dari snapshot approver (tidak menyetujui SPP sendiri).
 * Nullable: tabel sudah ada, baris lama (jika ada) tidak punya pengaju tercatat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('program_disbursements', function (Blueprint $table) {
            $table->foreignId('submitted_by')->nullable()->after('organization_unit_id')
                ->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('program_disbursements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
        });
    }
};
