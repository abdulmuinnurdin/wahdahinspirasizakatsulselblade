<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

/**
 * SQL MySQL migration index `trace_id` (§25 D-15) di-compile tanpa dieksekusi, seperti
 * MysqlMigrationIdentifierLengthTest. Sengaja TANPA RefreshDatabase: test ini mengganti koneksi
 * default ke mysql, sehingga transaction RefreshDatabase pada sqlite :memory: tidak akan di-rollback
 * dan merusak test berikutnya.
 */
class AuditTraceIdIndexMysqlTest extends TestCase
{
    private const MIGRATION = 'migrations/2026_12_23_100000_add_trace_id_index_to_audit_logs_tables.php';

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
