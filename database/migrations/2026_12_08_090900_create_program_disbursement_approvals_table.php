<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jejak approval berjenjang per SPP (docs/prd/feature/16-program-management.md §3.10).
     *
     * 1 BARIS PER APPROVER PER TIER (bukan 1 baris per tier) — unanimous per tier
     * dikonfirmasi user: tier dianggap approved hanya setelah SEMUA baris tier tsb
     * berstatus `approved` (BR-PRG-08). `approver_user_id` WAJIB diisi saat baris dibuat
     * (snapshot approver yang berhak di tier itu saat tier diaktifkan).
     *
     * - `superseded`: approver kehilangan permission sebelum sempat memutuskan -> baris lama
     *   dibatalkan (bukan dihapus, tetap auditable), baris pengganti dibuat untuk user baru
     *   (BR-PRG-10c, auto-reassign).
     * - Tier yang TIDAK punya approver sama sekali di-auto-skip (BR-PRG-10b) dan tidak
     *   menghasilkan baris di tabel ini untuk tier tsb.
     */
    public function up(): void
    {
        Schema::create('program_disbursement_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('disbursement_id')->constrained('program_disbursements')->cascadeOnDelete();
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->unsignedInteger('tier_order');
            $table->foreignId('approver_user_id')->constrained('users')->restrictOnDelete();
            $table->enum('decision', ['pending', 'approved', 'rejected', 'superseded'])->default('pending');
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['disbursement_id', 'tier_order']);
            $table->unique(['disbursement_id', 'tier_order', 'approver_user_id'], 'prog_disb_approvals_unique_per_tier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_disbursement_approvals');
    }
};
