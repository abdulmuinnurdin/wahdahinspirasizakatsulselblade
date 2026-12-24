<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data Donatur (docs/prd/feature/14-master-donatur.md §3.2).
     *
     * - `nik`/`npwp` kolom `text` (ciphertext, cast `encrypted` Mode A — skill msd-laravel-encrypt),
     *   TANPA kolom hash/blind-index (dikonfirmasi user: cukup enkripsi, tidak perlu exact-search/unique).
     * - `phone`/`email` SENGAJA plaintext (bukan terenkripsi) karena wajib bisa di-LIKE untuk
     *   filter[search] (FR-DNT-02) — trade-off dikonfirmasi user, lihat PRD §9.
     * - `outlet_id` NOT NULL (BR-DNT-12 — Gerai wajib).
     * - Foto disimpan sebagai kolom langsung (pola A skill msd-laravel-upload §5), bukan
     *   polymorphic file_attachments, karena masing-masing field selalu tepat 1 file.
     */
    public function up(): void
    {
        Schema::create('donaturs', function (Blueprint $table) {
            $table->id();

            // Wajib
            $table->string('donatur_code')->unique();
            $table->foreignId('donatur_type_id')->constrained('donatur_types')->restrictOnDelete();
            $table->string('name');
            $table->text('address');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->enum('status', ['active', 'inactive', 'blocked'])->default('active');
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('province_id')->constrained('provinces')->restrictOnDelete();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();

            // Tambahan Identitas
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('home_photo_disk')->nullable();
            $table->string('home_photo_path')->nullable();
            $table->string('home_photo_original_name')->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->text('nik')->nullable();
            $table->text('npwp')->nullable();
            $table->string('npwz')->nullable();
            $table->string('ktp_photo_disk')->nullable();
            $table->string('ktp_photo_path')->nullable();
            $table->string('ktp_photo_original_name')->nullable();
            $table->string('kk_photo_disk')->nullable();
            $table->string('kk_photo_path')->nullable();
            $table->string('kk_photo_original_name')->nullable();
            $table->string('wiz_information_source')->nullable();

            // Tambahan Pekerjaan
            $table->foreignId('occupation_id')->nullable()->constrained('occupations')->restrictOnDelete();
            $table->string('company_name')->nullable();
            $table->string('job_title')->nullable();
            $table->foreignId('business_field_id')->nullable()->constrained('business_fields')->restrictOnDelete();
            $table->decimal('income', 15, 2)->nullable();
            $table->foreignId('education_level_id')->nullable()->constrained('education_levels')->restrictOnDelete();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donaturs');
    }
};
