<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Goals Tahunan (docs/prd/feature/16-program-management.md §2.1, §3.6).
     *
     * BUKAN master data biasa — UX-nya landing page grup sidebar Program meminta pilih
     * `year` lebih dulu sebelum menampilkan list+CRUD (BR-PRG-04). Default saat ini: 1 Goals
     * nasional per tahun (`year` unique), belum dipecah per Unit Organisasi (OQ-PRG-01).
     */
    public function up(): void
    {
        Schema::create('annual_goals', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->string('name');
            $table->decimal('target_amount', 15, 2)->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'active', 'closed'])->default('draft');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annual_goals');
    }
};
