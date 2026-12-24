<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pelatihan yang diikuti Amil (docs/prd/feature/05). Sama pola dengan amil_certifications. */
    public function up(): void
    {
        Schema::create('amil_trainings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('amil_id')->constrained('amils')->cascadeOnDelete();
            $table->string('name');
            $table->string('organizer');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->string('certificate_number')->nullable();
            $table->foreignId('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_trainings');
    }
};
