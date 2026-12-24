<?php

namespace Tests\Feature\Database;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Index `trace_id` untuk tautan dan export lewat trace ID (docs/prd/feature/09-audit-trail.md §25 D-15).
 * Suite berjalan di sqlite; SQL MySQL-nya diuji di AuditTraceIdIndexMysqlTest.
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
}
