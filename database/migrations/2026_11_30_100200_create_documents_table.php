<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Entitas file (docs/prd/feature/04-master-education-document.md). Kepemilikan oleh Amil
     * (amil_documents) dan mekanisme upload/validasi ditangani fitur 05 — migration ini
     * hanya skema dasar. `expires_at` nullable (BR-DOC-07, topik 8e diskusPRD3.txt) — hanya
     * relevan untuk document_type yang punya tanggal kadaluarsa (mis. KTP).
     */
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_type_id')->constrained('document_types')->restrictOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
