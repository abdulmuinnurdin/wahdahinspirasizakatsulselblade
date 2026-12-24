<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Profil Amil (docs/prd/feature/05-amil-profile-personal-data.md). BR-AMIL-01/02/03:
     * satu user maksimal satu amils (unique user_id). `avatar_path` disk-nya SELALU
     * public (config upload.categories.image), terpisah dari storage dokumen privat
     * (BR-AMIL-08, keputusan diskusPRD3.txt topik 3).
     */
    public function up(): void
    {
        Schema::create('amils', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('code')->unique();
            $table->string('full_name');
            $table->string('place_of_birth')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('phone')->nullable();
            $table->string('avatar_path')->nullable();
            $table->date('started_at')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amils');
    }
};
