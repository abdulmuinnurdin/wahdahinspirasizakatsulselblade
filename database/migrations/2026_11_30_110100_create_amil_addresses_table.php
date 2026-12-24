<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Alamat Amil, bisa lebih dari satu (docs/prd/feature/05). Keputusan diskusPRD3.txt
     * topik 2: BEBAS TEKS PENUH (tanpa FK ke master geography), address_type bebas label.
     */
    public function up(): void
    {
        Schema::create('amil_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->string('address_type');
            $table->text('address');
            $table->string('postal_code')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_addresses');
    }
};
