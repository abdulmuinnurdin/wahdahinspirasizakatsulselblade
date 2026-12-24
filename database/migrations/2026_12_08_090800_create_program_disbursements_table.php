<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * SPP — Surat Permintaan Pencairan (docs/prd/feature/16-program-management.md §3.9).
     *
     * - `campaign_id` WAJIB (BR-PRG-05) — setiap SPP selalu di bawah satu Kegiatan/Campaign,
     *   beda dengan transaksi donasi (modul terpisah) yang boleh tanpa campaign (§2.3).
     * - `organization_unit_id` diisi otomatis dari unit user login saat submit (BR-PRG-06),
     *   bukan dropdown manual — tidak ada field "Tingkat Admin Penginput" di sini.
     * - `current_tier_organization_unit_id` nullable: null berarti proses sudah final
     *   (approved/rejected tanpa tier aktif berikutnya).
     * - `disbursed_at`/`disbursed_by` mencatat transisi approved -> disbursed (FR-PRG-08,
     *   BR-PRG-11), aksi terpisah dari approval berjenjang.
     */
    public function up(): void
    {
        Schema::create('program_disbursements', function (Blueprint $table) {
            $table->id();
            $table->string('disbursement_code')->unique();
            $table->foreignId('campaign_id')->constrained('program_campaigns')->restrictOnDelete();
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->date('activity_date');
            $table->foreignId('asnaf_category_id')->constrained('asnaf_categories')->restrictOnDelete();
            $table->unsignedInteger('mustahik_count');
            $table->unsignedInteger('pm_count');
            $table->decimal('requested_amount', 15, 2);
            $table->foreignId('fund_source_id')->constrained('fund_sources')->restrictOnDelete();
            $table->foreignId('distribution_type_id')->constrained('distribution_types')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->enum('status', ['submitted', 'in_review', 'approved', 'rejected', 'disbursed'])->default('submitted');
            $table->foreignId('current_tier_organization_unit_id')->nullable()->constrained('organization_units')->restrictOnDelete();
            $table->timestamp('disbursed_at')->nullable();
            $table->foreignId('disbursed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('current_tier_organization_unit_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_disbursements');
    }
};
