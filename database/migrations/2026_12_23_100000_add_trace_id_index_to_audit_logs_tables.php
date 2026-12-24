<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * docs/prd/feature/09-audit-trail.md §25 D-15: tautan dan export lewat trace ID memfilter
     * `audit_logs` / `audit_logs_completed` hanya dengan `trace_id` (tanpa rentang tanggal),
     * jadi kolom itu perlu index seperti `user_activity_logs`. Index satu kolom biasa: di MySQL
     * (InnoDB) dibuat online tanpa mengunci tulis, di sqlite cukup CREATE INDEX.
     */
    public function up(): void
    {
        foreach (['audit_logs', 'audit_logs_completed'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->index('trace_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['audit_logs', 'audit_logs_completed'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropIndex(['trace_id']);
            });
        }
    }
};
