<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Aktivitas user (docs/prd/feature/09-audit-trail.md §15, §15.1). APPEND-ONLY (BR-ACT-02):
 * tidak ada kolom `updated_at`, tidak ada update/delete dari aplikasi. Satu-satunya
 * pengecualian adalah pemindahan arsip ke `user_activity_logs_completed` (BR-ACT-13).
 *
 * - `user_id` FK ke users TANPA aksi on delete: user hanya di-soft delete (§25 D-03),
 *   jadi baris aktivitas tidak pernah ikut diubah oleh cascade/null-on-delete.
 * - `organization_unit_id` sama dengan audit_logs (snapshot Unit Pemilik Log, BR-ACT-15).
 * - `actor_type` membedakan Pelaku `user`, `guest` (mis. login gagal dengan akun tidak
 *   dikenal) dan `system` (scheduler/queue, BR-ACT-11) karena ketiganya bisa punya
 *   `user_id` null.
 * - `email_hash`: HMAC email untuk login gagal (BR-ACT-05). Email asli tidak pernah disimpan.
 * - `category`, `result`, `channel`, `actor_type` sengaja string, bukan enum DB: nilai yang
 *   sah dijaga konstanta di App\Models\UserActivityLog\UserActivityLog, sehingga menambah
 *   nilai baru (mis. `record`, §25 D-05) tidak butuh ALTER TABLE pada tabel bervolume tinggi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('user_name')->nullable();
            $table->string('actor_type', 16);
            $table->foreignId('organization_unit_id')->nullable()->constrained('organization_units')->nullOnDelete();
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

            $table->index(['user_id', 'created_at']);
            $table->index(['category', 'created_at']);
            $table->index(['menu_key', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index('trace_id');
            $table->index('created_at');
            $table->index('email_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_activity_logs');
    }
};
