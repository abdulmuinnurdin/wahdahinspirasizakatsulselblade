<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pundi Sedekah & Kotak Amal (docs/prd/feature/22-penghimpunan-transaksi.md §4.3, BR-PHM-05–08).
     * Tanpa delete: record lama ditarik (`withdrawn`) lalu dibuat record baru (BR-PHM-06).
     *
     * `zisco_container_counters` menyimpan nomor terakhir per type (PS-/KA-), dikunci
     * lockForUpdate() di dalam transaction saat membuat kode — bukan MAX()+1 tanpa lock.
     */
    public function up(): void
    {
        Schema::create('zisco_container_counters', function (Blueprint $table) {
            $table->string('type', 20)->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('zisco_containers', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('code', 20)->unique();
            $table->foreignId('donatur_id')->constrained('donaturs')->restrictOnDelete();
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->string('status', 20)->default('active');
            $table->timestamp('status_changed_at')->nullable();
            $table->text('status_note')->nullable();
            $table->unsignedSmallInteger('pickup_interval_days')->default(30);
            $table->foreignId('preferred_amil_id')->nullable()->constrained('amils')->nullOnDelete();
            $table->date('placed_at');
            $table->string('location_note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['organization_unit_id', 'type', 'status']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zisco_containers');
        Schema::dropIfExists('zisco_container_counters');
    }
};
