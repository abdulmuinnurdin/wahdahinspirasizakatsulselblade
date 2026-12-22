<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PDO;
use Tests\TestCase;

/**
 * Index `trace_id` untuk tautan dan export lewat trace ID (.prd/feature/09-audit-trail.md §25 D-15).
 * Suite berjalan di sqlite; SQL MySQL-nya di-compile tanpa dieksekusi (lihat
 * MysqlMigrationIdentifierLengthTest), supaya tidak ada DB MySQL asli yang tersentuh.
 */
class AuditTraceIdIndexTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_12_23_100000_add_trace_id_index_to_audit_logs_tables.php';

    public function test_live_and_archive_audit_logs_have_a_trace_id_index(): void
    {
        $this->assertTrue(Schema::hasIndex('audit_logs', ['trace_id']));
        $this->assertTrue(Schema::hasIndex('audit_logs_completed', ['trace_id']));
    }

    public function test_migration_rolls_back_cleanly_on_sqlite(): void
    {
        $migration = require database_path(self::MIGRATION);

        $migration->down();

        $this->assertFalse(Schema::hasIndex('audit_logs', ['trace_id']));
        $this->assertFalse(Schema::hasIndex('audit_logs_completed', ['trace_id']));

        $migration->up();

        $this->assertTrue(Schema::hasIndex('audit_logs', ['trace_id']));
    }

    public function test_migration_compiles_to_plain_index_statements_on_mysql(): void
    {
        $pdo = new PDO('sqlite::memory:');
        config(['database.default' => 'mysql']);
        DB::connection('mysql')->setPdo($pdo)->setReadPdo($pdo);
        $migration = require database_path(self::MIGRATION);

        $up = array_column(DB::connection('mysql')->pretend(fn () => $migration->up()), 'query');
        $down = array_column(DB::connection('mysql')->pretend(fn () => $migration->down()), 'query');

        $this->assertSame([
            'alter table `audit_logs` add index `audit_logs_trace_id_index`(`trace_id`)',
            'alter table `audit_logs_completed` add index `audit_logs_completed_trace_id_index`(`trace_id`)',
        ], $up);
        $this->assertSame([
            'alter table `audit_logs` drop index `audit_logs_trace_id_index`',
            'alter table `audit_logs_completed` drop index `audit_logs_completed_trace_id_index`',
        ], $down);
    }
}
