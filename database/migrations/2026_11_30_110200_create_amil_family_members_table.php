<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Anggota keluarga Amil (docs/prd/feature/05). Keputusan diskusPRD3.txt topik 2:
     * relationship_type minimal 4 kategori. Istri BOLEH poligami — TIDAK ADA unique
     * constraint yang membatasi satu amil hanya boleh punya satu record istri.
     */
    public function up(): void
    {
        Schema::create('amil_family_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->enum('relationship_type', ['istri', 'anak', 'orang_tua', 'saudara']);
            $table->string('name');
            $table->date('date_of_birth')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_family_members');
    }
};
