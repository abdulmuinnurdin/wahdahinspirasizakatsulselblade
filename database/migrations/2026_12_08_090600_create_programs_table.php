<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Program (docs/prd/feature/16-program-management.md §3.7).
     *
     * - `cluster_id`/`field_id` dipilih INDEPENDEN satu sama lain (dikonfirmasi §2.2, BR-PRG-01)
     *   — tidak ada validasi hierarki/cascading antar keduanya.
     * - `organization_unit_id` boleh unit di level MANAPUN (Gerai/Wilayah/Pusat), tidak harus
     *   selalu Gerai (dikonfirmasi §2.2b).
     * - `program_code` auto-generated oleh Service (BR-PRG-02), migration hanya menjamin unique.
     */
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('program_code')->unique();
            $table->foreignId('annual_goal_id')->constrained('annual_goals')->restrictOnDelete();
            $table->foreignId('cluster_id')->constrained('program_clusters')->restrictOnDelete();
            $table->foreignId('field_id')->constrained('program_fields')->restrictOnDelete();
            $table->foreignId('organization_unit_id')->constrained('organization_units')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('target_amount', 15, 2)->nullable();
            $table->enum('status', ['draft', 'active', 'closed'])->default('draft');
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
