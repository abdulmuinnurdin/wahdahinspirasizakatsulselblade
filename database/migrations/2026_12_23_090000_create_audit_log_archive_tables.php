<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Arsip log (docs/prd/feature/09-audit-trail.md FR-ACT-08, BR-ACT-13): baris yang melewati masa
 * simpan dipindah dari `audit_logs` / `user_activity_logs` ke tabel `_completed` ini oleh
 * `php artisan audit:archive`.
 *
 * - Kolom sama dengan tabel asal (termasuk kolom/index yang ditambahkan belakangan), plus
 *   `archived_at`.
 * - `id` adalah id ASLI dari tabel asal, bukan auto increment: baris arsip tetap bisa
 *   dirujuk dengan id yang sama, dan id inilah kunci idempotensi pemindahan.
 * - Sengaja TANPA foreign key: arsip tidak boleh ikut diubah (null on delete) atau
 *   menghalangi perubahan di tabel lain, dan isinya harus persis sama dengan saat dipindah.
 * - Index hanya untuk pola baca halaman/API Audit (scope unit, filter, urut created_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs_completed', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->unsignedBigInteger('subject_user_id')->nullable();
            $table->string('subject_user_name')->nullable();
            $table->unsignedBigInteger('organization_unit_id')->nullable();
            $table->string('event');
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->uuid('trace_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('archived_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('event');
            $table->index('actor_id');
            $table->index('organization_unit_id');
            $table->index('created_at');
        });

        Schema::create('user_activity_logs_completed', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_name')->nullable();
            $table->string('actor_type', 16);
            $table->unsignedBigInteger('organization_unit_id')->nullable();
            $table->string('category', 32);
            $table->string('activity', 100);
            $table->string('menu_key', 100)->nullable();
            $table->string('route')->nullable();
            $table->string('http_method', 10)->nullable();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('result', 16);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->string('channel', 8)->nullable();
            $table->json('metadata')->nullable();
            $table->string('email_hash', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->uuid('trace_id')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('archived_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['category', 'created_at']);
            $table->index(['menu_key', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('organization_unit_id');
            $table->index('trace_id');
            $table->index('created_at');
            $table->index('email_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity_logs_completed');
        Schema::dropIfExists('audit_logs_completed');
    }
};
