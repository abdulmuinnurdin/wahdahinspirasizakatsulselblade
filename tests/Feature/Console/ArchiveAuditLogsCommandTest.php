<?php

namespace Tests\Feature\Console;

use App\Models\AuditLog\AuditLog;
use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CapturesLogChannels;
use Tests\TestCase;

/** FR-ACT-08, BR-ACT-13/14, AC-ACT-14/15 (docs/prd/feature/09-audit-trail.md). */
class ArchiveAuditLogsCommandTest extends TestCase
{
    use CapturesLogChannels, RefreshDatabase;

    private const NOW = '2026-12-22 03:00:00';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::NOW));
        config(['audit.retention_days' => 365, 'audit.archive_chunk_size' => 500]);
    }

    private function auditLogAgedDays(int $days, array $attributes = []): AuditLog
    {
        return AuditLog::factory()->create([
            'created_at' => Carbon::parse(self::NOW)->subDays($days),
            'old_values' => ['name' => 'Lama'],
            'new_values' => ['name' => 'Baru'],
            ...$attributes,
        ]);
    }

    private function activityAgedDays(int $days, array $attributes = []): UserActivityLog
    {
        return UserActivityLog::factory()->create([
            'created_at' => Carbon::parse(self::NOW)->subDays($days),
            'metadata' => ['filters' => ['date_from']],
            ...$attributes,
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function rows(string $table, array $ids): Collection
    {
        return DB::table($table)->whereIn('id', $ids)->orderBy('id')->get()->map(fn (object $row) => (array) $row);
    }

    public function test_rows_past_retention_move_with_identical_content_and_newer_rows_stay(): void
    {
        $oldAudit = $this->auditLogAgedDays(400, ['old_values' => ['nik' => '[HIDDEN]', 'name' => 'A'], 'reason' => 'koreksi']);
        $newAudit = $this->auditLogAgedDays(364);
        $oldActivity = $this->activityAgedDays(366, ['email_hash' => str_repeat('a', 64)]);
        $newActivity = $this->activityAgedDays(10);

        $auditBefore = $this->rows('audit_logs', [$oldAudit->id]);
        $activityBefore = $this->rows('user_activity_logs', [$oldActivity->id]);

        $this->artisan('audit:archive')->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $oldAudit->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $newAudit->id]);
        $this->assertDatabaseMissing('user_activity_logs', ['id' => $oldActivity->id]);
        $this->assertDatabaseHas('user_activity_logs', ['id' => $newActivity->id]);

        $archivedAudit = $this->rows('audit_logs_completed', [$oldAudit->id]);
        $archivedActivity = $this->rows('user_activity_logs_completed', [$oldActivity->id]);

        $this->assertSame($auditBefore->all(), $archivedAudit->map(fn (array $row) => collect($row)->except('archived_at')->all())->all());
        $this->assertSame($activityBefore->all(), $archivedActivity->map(fn (array $row) => collect($row)->except('archived_at')->all())->all());
        $this->assertSame(self::NOW, $archivedAudit->first()['archived_at']);
        $this->assertDatabaseCount('audit_logs_completed', 1);
        $this->assertDatabaseCount('user_activity_logs_completed', 1);
    }

    public function test_changing_retention_days_changes_the_cutoff(): void
    {
        $log = $this->auditLogAgedDays(60);

        $this->artisan('audit:archive')->assertSuccessful();
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);

        config(['audit.retention_days' => 30]);

        $this->artisan('audit:archive')->assertSuccessful();
        $this->assertDatabaseMissing('audit_logs', ['id' => $log->id]);
        $this->assertDatabaseHas('audit_logs_completed', ['id' => $log->id]);
    }

    public function test_rows_are_moved_in_batches_of_the_configured_chunk_size(): void
    {
        config(['audit.archive_chunk_size' => 2]);
        $ids = collect(range(1, 5))->map(fn () => $this->auditLogAgedDays(400)->id);
        collect(range(1, 4))->each(fn () => $this->activityAgedDays(400));

        $this->artisan('audit:archive')
            ->expectsTable(['Tabel', 'Melewati masa simpan', 'Dipindah', 'Batch', 'Status'], [
                ['audit_logs', 5, 5, 3, 'OK'],
                ['user_activity_logs', 4, 4, 2, 'OK'],
            ])
            ->assertSuccessful();

        $this->assertSame($ids->all(), DB::table('audit_logs_completed')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertDatabaseCount('user_activity_logs', 0);
    }

    public function test_rerun_moves_nothing_and_creates_no_duplicates(): void
    {
        $ids = collect(range(1, 3))->map(fn () => $this->auditLogAgedDays(400)->id);

        $this->artisan('audit:archive')->assertSuccessful();
        $archived = $this->rows('audit_logs_completed', $ids->all());

        $this->artisan('audit:archive')
            ->expectsTable(['Tabel', 'Melewati masa simpan', 'Dipindah', 'Batch', 'Status'], [
                ['audit_logs', 0, 0, 0, 'OK'],
                ['user_activity_logs', 0, 0, 0, 'OK'],
            ])
            ->assertSuccessful();

        $this->assertSame($archived->all(), $this->rows('audit_logs_completed', $ids->all())->all());
    }

    public function test_row_already_present_in_archive_is_not_copied_twice_but_still_removed_from_source(): void
    {
        $log = $this->auditLogAgedDays(400);
        $copy = [...(array) DB::table('audit_logs')->find($log->id), 'archived_at' => '2026-12-01 00:00:00'];
        DB::table('audit_logs_completed')->insert($copy);

        $this->artisan('audit:archive')->assertSuccessful();

        $this->assertDatabaseMissing('audit_logs', ['id' => $log->id]);
        $this->assertSame([$copy], $this->rows('audit_logs_completed', [$log->id])->all());
    }

    public function test_failing_batch_rolls_back_fully_logs_urgent_and_rerun_finishes(): void
    {
        $this->captureLogChannels('cron', 'urgent');
        config(['audit.archive_chunk_size' => 2]);
        $ids = collect(range(1, 4))->map(fn () => $this->auditLogAgedDays(400)->id);
        $activity = $this->activityAgedDays(400);

        // Baris ke-4 (batch kedua) gagal disalin: baris ke-3 di batch yang sama harus ikut batal.
        DB::unprepared("CREATE TRIGGER fail_archive BEFORE INSERT ON audit_logs_completed WHEN NEW.id = {$ids[3]} BEGIN SELECT RAISE(ABORT, 'boom'); END;");

        $this->artisan('audit:archive')
            ->expectsTable(['Tabel', 'Melewati masa simpan', 'Dipindah', 'Batch', 'Status'], [
                ['audit_logs', 4, 2, 1, 'GAGAL'],
                ['user_activity_logs', 1, 1, 1, 'OK'],
            ])
            ->assertFailed();

        $this->assertSame([$ids[0], $ids[1]], DB::table('audit_logs_completed')->orderBy('id')->pluck('id')->all());
        $this->assertSame([$ids[2], $ids[3]], DB::table('audit_logs')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseHas('user_activity_logs_completed', ['id' => $activity->id]);
        $this->assertLogged('urgent', 'error', '[AuditArchiveService] => MOVETABLE');
        $this->assertLogged('cron', 'error', '=> moveBatch : FAILED');

        DB::unprepared('DROP TRIGGER fail_archive');

        $this->artisan('audit:archive')->assertSuccessful();

        $this->assertSame($ids->all(), DB::table('audit_logs_completed')->orderBy('id')->pluck('id')->all());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_dry_run_reports_counts_and_changes_nothing(): void
    {
        $this->auditLogAgedDays(400);
        $this->auditLogAgedDays(1);
        $this->activityAgedDays(400);
        $auditBefore = DB::table('audit_logs')->orderBy('id')->get();
        $activityBefore = DB::table('user_activity_logs')->orderBy('id')->get();

        $this->artisan('audit:archive --dry-run')
            ->expectsOutputToContain('DRY-RUN')
            ->expectsTable(['Tabel', 'Melewati masa simpan', 'Dipindah', 'Batch', 'Status'], [
                ['audit_logs', 1, 0, 0, 'OK'],
                ['user_activity_logs', 1, 0, 0, 'OK'],
            ])
            ->assertSuccessful();

        $this->assertEquals($auditBefore, DB::table('audit_logs')->orderBy('id')->get());
        $this->assertEquals($activityBefore, DB::table('user_activity_logs')->orderBy('id')->get());
        $this->assertDatabaseCount('audit_logs_completed', 0);
        $this->assertDatabaseCount('user_activity_logs_completed', 0);
    }

    public function test_success_logs_moved_counts_to_cron(): void
    {
        $this->captureLogChannels('cron', 'urgent');
        $this->auditLogAgedDays(400);

        $this->artisan('audit:archive')->assertSuccessful();

        $this->assertLogged('cron', 'info', '=> moveTable : SUCCESS: 1 rows');
        $this->assertLogged('cron', 'info', '=> archive : SUCCESS');
        $this->assertNothingLogged('urgent');
    }

    public function test_retention_below_one_day_is_refused_without_moving_anything(): void
    {
        $this->captureLogChannels('cron', 'urgent');
        config(['audit.retention_days' => 0]);
        $log = $this->auditLogAgedDays(1);

        $this->artisan('audit:archive')->assertFailed();

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
        $this->assertLogged('urgent', 'error', '=> archive : INVALID_CONFIG');
    }

    public function test_command_is_scheduled_daily_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains($event->command ?? '', 'audit:archive'));

        $this->assertNotNull($event);
        $this->assertSame('30 2 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
