<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penempatan/amanah Amil (docs/prd/feature/07-assignment-context-switching.md). BR-ASG-01:
     * satu amil boleh punya banyak assignment aktif sekaligus. `amil_employment_id`
     * SENGAJA BELUM ADA di migration ini — fitur 08 (Employment) belum dibangun, akan
     * ditambahkan via migration ALTER TABLE terpisah begitu fitur 08 selesai (OQ-ASG-04
     * masih terbuka: wajib atau nullable). BR-ASG-03 (unique active per unit) dan
     * BR-ASG-04 (max 1 primary aktif) divalidasi di service layer, bukan DB constraint
     * (MySQL tidak dukung partial unique index bersyarat status=active).
     */
    public function up(): void
    {
        Schema::create('amil_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_member_id')->constrained('organization_members')->restrictOnDelete();
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->foreignId('position_id')->constrained('positions')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->string('status')->default('active');
            $table->date('starts_at');
            $table->date('ends_at')->nullable();
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['organization_member_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('amil_assignments');
    }
};
