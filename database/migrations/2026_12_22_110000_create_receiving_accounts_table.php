<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master Rekening Penerimaan (docs/prd/feature/22-penghimpunan-transaksi.md §4.2, FR-PHM-02):
     * rekening bank / akun merchant milik satu Organization Unit. Tanpa delete (BR-PHM-03).
     */
    public function up(): void
    {
        Schema::create('receiving_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_method_id')->constrained('payment_methods')->restrictOnDelete();
            $table->string('account_number', 64);
            $table->string('account_name');
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['payment_method_id', 'account_number']);
            $table->index(['organization_unit_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receiving_accounts');
    }
};
