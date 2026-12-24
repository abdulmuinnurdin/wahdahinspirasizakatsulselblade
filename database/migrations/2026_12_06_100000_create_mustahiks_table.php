<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data Mustahik (docs/prd/feature/15-master-mustahik.md §3.1).
     *
     * - `nik`/`no_kk`/`phone` kolom `text` (ciphertext, cast `encrypted` Mode A — skill
     *   msd-laravel-encrypt), TANPA kolom hash/blind-index (BR-MHK-05/06, dikonfirmasi:
     *   beda dari `donaturs.phone` yang plaintext — Mustahik tidak butuh search-by-phone).
     * - `country_id`/`province_id`/`city_id`/`outlet_id` NOT NULL (wilayah domisili wajib,
     *   BR-MHK-01, konsisten BR-DNT-03-05/12). `ktp_address` tetap 1 kolom teks bebas,
     *   breakdown wilayah HANYA berlaku untuk alamat domisili (§2/§3.1 PRD).
     * - `district_name`/`village_name` wajib teks bebas (BR-MHK-10) — TIDAK ada master
     *   data hierarkis baru untuk Kecamatan/Kelurahan (ditunda, lihat OQ-MHK-02).
     * - Seluruh foto (`home_photo_*`, `profile_photo_*`, `ktp_photo_*`, `kk_photo_*`)
     *   disk PRIVAT (BR-MHK-11) — beda dari `donaturs.home_photo_*` yang publik. Kolom
     *   langsung (pola A skill msd-laravel-upload §5), bukan polymorphic file_attachments.
     * - `total_family_income` computed/read-only (BR-MHK-07) — tetap kolom fisik (bukan
     *   dihitung on-the-fly di query) supaya bisa langsung ditampilkan/difilter nanti.
     */
    public function up(): void
    {
        Schema::create('mustahiks', function (Blueprint $table) {
            $table->id();

            // Wajib
            $table->string('mustahik_code')->unique();
            $table->string('name');
            $table->text('ktp_address');
            $table->text('domicile_address');
            $table->foreignId('country_id')->constrained('countries')->restrictOnDelete();
            $table->foreignId('province_id')->constrained('provinces')->restrictOnDelete();
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('district_name');
            $table->string('village_name');
            $table->string('hamlet')->nullable();
            $table->string('rt', 10)->nullable();
            $table->string('rw', 10)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->enum('domicile_status', ['tetap', 'sementara', 'mengungsi']);
            $table->foreignId('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->text('phone');
            $table->enum('status', ['active', 'inactive'])->default('active');

            // Tambahan Identitas
            $table->string('home_photo_disk')->nullable();
            $table->string('home_photo_path')->nullable();
            $table->string('home_photo_original_name')->nullable();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('religion')->nullable();
            $table->text('nik')->nullable();
            $table->text('no_kk')->nullable();
            $table->string('ktp_photo_disk')->nullable();
            $table->string('ktp_photo_path')->nullable();
            $table->string('ktp_photo_original_name')->nullable();
            $table->string('kk_photo_disk')->nullable();
            $table->string('kk_photo_path')->nullable();
            $table->string('kk_photo_original_name')->nullable();
            $table->enum('marital_status', ['belum_menikah', 'menikah', 'cerai_hidup', 'cerai_mati'])->nullable();
            $table->string('profile_photo_disk')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('profile_photo_original_name')->nullable();
            $table->enum('residency_status', ['wni', 'wna'])->nullable();

            // Tambahan Keluarga dan Tanggungan
            $table->string('head_of_family_name')->nullable();
            $table->enum('relationship_to_head', ['diri_sendiri', 'suami', 'istri', 'anak', 'orang_tua', 'lainnya'])->nullable();
            $table->unsignedInteger('family_member_count')->nullable();
            $table->unsignedInteger('dependent_count')->nullable();
            $table->unsignedInteger('children_count')->nullable();
            $table->unsignedInteger('schooling_children_count')->nullable();
            $table->unsignedInteger('dropout_children_count')->nullable();
            $table->unsignedInteger('elderly_count')->nullable();
            $table->unsignedInteger('disabled_member_count')->nullable();
            $table->unsignedInteger('unemployed_member_count')->nullable();
            $table->enum('orphan_status', ['yatim', 'piatu', 'yatim_piatu', 'tidak'])->nullable();

            // Tambahan Pekerjaan dan Ekonomi
            $table->foreignId('occupation_id')->nullable()->constrained('occupations')->restrictOnDelete();
            $table->string('secondary_occupation')->nullable();
            $table->enum('employment_status', ['tetap', 'kontrak', 'harian', 'tidak_bekerja'])->nullable();
            $table->string('workplace_name')->nullable();
            $table->foreignId('business_field_id')->nullable()->constrained('business_fields')->restrictOnDelete();
            $table->decimal('primary_income', 15, 2)->nullable();
            $table->decimal('additional_income', 15, 2)->nullable();
            $table->decimal('spouse_income', 15, 2)->nullable();
            $table->decimal('family_member_income', 15, 2)->nullable();
            $table->decimal('total_family_income', 15, 2)->nullable();
            $table->decimal('food_expense', 15, 2)->nullable();
            $table->decimal('education_expense', 15, 2)->nullable();
            $table->decimal('health_expense', 15, 2)->nullable();
            $table->decimal('housing_expense', 15, 2)->nullable();
            $table->decimal('transportation_expense', 15, 2)->nullable();
            $table->decimal('debt_amount', 15, 2)->nullable();
            $table->string('debt_source')->nullable();
            $table->text('productive_assets')->nullable();
            $table->text('nonproductive_assets')->nullable();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mustahiks');
    }
};
