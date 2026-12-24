<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §4.5/§4.6, kontrak
     * PRD 16 §2.3). Tidak ada soft delete dan tidak pernah di-update selain status/verifikasi
     * (ADR 0003). Kolom Zisco (zisco_container_id, pickup_schedule_id) ditambah migration
     * Zisco (ticket 08/10).
     */
    public function up(): void
    {
        Schema::create('donation_transaction_counters', function (Blueprint $table) {
            // BR-PHM-20: satu baris per bulan (YYYYMM), di-lock saat mengambil nomor.
            $table->char('period', 6)->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('donation_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 20)->unique();
            $table->string('source', 16);
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->foreignId('donatur_id')->nullable()->constrained('donaturs')->restrictOnDelete();
            $table->foreignId('donatur_category_id')->constrained('donatur_categories')->restrictOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('program_campaigns')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->foreignId('receiving_account_id')->nullable()->constrained('receiving_accounts')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->date('received_date');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->boolean('is_anonymous')->default(false);
            $table->text('notes')->nullable();
            // Bukti transfer opsional, disk privat (BR-PHM-22, skill msd-laravel-upload §5A).
            $table->string('proof_disk', 32)->nullable();
            $table->string('proof_path')->nullable();
            $table->string('proof_original_name')->nullable();
            $table->string('status', 20)->default('success');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['organization_unit_id', 'received_date']);
            $table->index(['status', 'verified_at']);
            $table->index('received_date');
            $table->index(['campaign_id', 'status']);
            $table->index(['donatur_id', 'received_date']);
        });

        Schema::create('donation_transaction_cancellations', function (Blueprint $table) {
            $table->id();
            // Nama index/foreign key ditulis eksplisit: nama otomatisnya lebih dari 64 karakter (batas MySQL).
            $table->foreignId('donation_transaction_id')
                ->constrained('donation_transactions', indexName: 'donation_cancellations_transaction_id_foreign')
                ->restrictOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->timestamp('requested_at');
            $table->string('decision', 16)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('decision_note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['donation_transaction_id', 'decision'], 'donation_cancellations_transaction_id_decision_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_transaction_cancellations');
        Schema::dropIfExists('donation_transactions');
        Schema::dropIfExists('donation_transaction_counters');
    }
};
