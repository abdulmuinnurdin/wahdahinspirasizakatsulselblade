<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kepemilikan dokumen oleh Amil (docs/prd/feature/05) — pivot amils <-> documents (fitur 04). */
    public function up(): void
    {
        Schema::create('amil_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->foreignId('document_id')->constrained('documents')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['amil_id', 'document_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_documents');
    }
};
