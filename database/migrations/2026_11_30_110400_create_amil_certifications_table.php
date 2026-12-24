<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sertifikasi Amil (docs/prd/feature/05). Keputusan diskusPRD3.txt topik 2: expires_at
     * nullable (mendukung expiry reminder fitur 12), document_id nullable (lampiran scan,
     * reuse mekanisme dokumen fitur 04).
     */
    public function up(): void
    {
        Schema::create('amil_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->string('name');
            $table->string('issuer');
            $table->string('certificate_number')->nullable();
            $table->date('issued_at');
            $table->dateTime('expires_at')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_certifications');
    }
};
