<?php

namespace Tests\Feature\Console;

use App\Http\Services\AuditSensitiveScrubService;
use App\Models\AuditLog\AuditLog;
use App\Support\AuditSensitiveData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ScrubSensitiveAuditDataCommandTest extends TestCase
{
    use RefreshDatabase;

    private const MASK = AuditSensitiveData::MASK;

    /** Baris lama (sebelum BR-ACT-09): factory tidak lewat AuditService, jadi nilai tersimpan apa adanya. */
    private function legacyRow(?array $old, ?array $new, array $attributes = []): AuditLog
    {
        return AuditLog::factory()->create(['old_values' => $old, 'new_values' => $new, ...$attributes]);
    }

    private function seedLegacyRows(): array
    {
        return [
            'mustahik' => $this->legacyRow(
                ['nik' => '7371010101010001', 'no_kk' => '7371010101010002', 'phone' => '081234567890', 'name' => 'Budi'],
                ['nik' => '7371010101010009', 'phone' => null, 'name' => 'Budi S'],
                ['event' => 'mustahik.updated', 'auditable_type' => 'App\\Models\\Mustahik\\Mustahik', 'reason' => 'koreksi'],
            ),
            'donatur' => $this->legacyRow(null, ['email' => 'donatur@example.test', 'name' => 'Ani'], ['event' => 'donatur.created']),
            'clean' => $this->legacyRow(['name' => 'A'], ['name' => 'B']),
            'masked' => $this->legacyRow(['nik' => self::MASK], ['nik' => self::MASK]),
        ];
    }

    public function test_dry_run_reports_counts_without_changing_rows_or_printing_values(): void
    {
        $rows = $this->seedLegacyRows();
        $before = DB::table('audit_logs')->orderBy('id')->get();

        $this->artisan('audit:scrub-sensitive')
            ->expectsOutputToContain('DRY-RUN')
            ->expectsTable(['Keterangan', 'Jumlah'], [
                ['Baris diperiksa (s.d. id '.$rows['masked']->id.')', 4],
                ['Baris yang akan diubah', 2],
                ['Nilai yang akan disembunyikan', 5],
            ])
            ->doesntExpectOutputToContain('7371010101010001')
            ->doesntExpectOutputToContain('donatur@example.test')
            ->assertSuccessful();

        $this->assertEquals($before, DB::table('audit_logs')->orderBy('id')->get());
    }

    public function test_execute_masks_only_sensitive_keys_and_keeps_nulls_and_other_columns(): void
    {
        $rows = $this->seedLegacyRows();
        $before = DB::table('audit_logs')->orderBy('id')->get()->keyBy('id');

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertSuccessful();

        $mustahik = $rows['mustahik']->fresh();
        $this->assertSame(['nik' => self::MASK, 'no_kk' => self::MASK, 'phone' => self::MASK, 'name' => 'Budi'], $mustahik->old_values);
        $this->assertSame(['nik' => self::MASK, 'phone' => null, 'name' => 'Budi S'], $mustahik->new_values);

        $donatur = $rows['donatur']->fresh();
        $this->assertNull($donatur->old_values);
        $this->assertSame(['email' => self::MASK, 'name' => 'Ani'], $donatur->new_values);

        $this->assertSame(['name' => 'A'], $rows['clean']->fresh()->old_values);

        // Kolom selain old_values/new_values tidak berubah sama sekali.
        $after = DB::table('audit_logs')->whereIn('id', $before->keys())->get()->keyBy('id');
        $untouched = fn ($row) => collect((array) $row)->except(['old_values', 'new_values'])->all();

        foreach ($before as $id => $row) {
            $this->assertSame($untouched($row), $untouched($after[$id]));
        }

        $this->assertSame($before[$rows['clean']->id]->old_values, $after[$rows['clean']->id]->old_values);
        $this->assertSame($before[$rows['masked']->id]->new_values, $after[$rows['masked']->id]->new_values);
    }

    public function test_execute_writes_one_audit_trail_row_with_counts_only(): void
    {
        $rows = $this->seedLegacyRows();

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertSuccessful();

        $trail = AuditLog::query()->where('event', AuditSensitiveScrubService::EVENT)->sole();

        $this->assertSame(AuditLog::class, $trail->auditable_type);
        $this->assertSame($rows['masked']->id, $trail->auditable_id);
        $this->assertNull($trail->actor_id);
        $this->assertNull($trail->old_values);
        $this->assertSame([
            'executed' => true,
            'last_audit_log_id' => $rows['masked']->id,
            'rows_scanned' => 4,
            'rows_affected' => 2,
            'fields_masked' => 5,
            'fields' => ['nik' => 2, 'no_kk' => 1, 'phone' => 1, 'email' => 1],
        ], $trail->new_values);
    }

    public function test_rerun_changes_nothing_and_writes_no_extra_audit_row(): void
    {
        $this->seedLegacyRows();

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertSuccessful();
        $afterFirstRun = DB::table('audit_logs')->orderBy('id')->get();

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')
            ->expectsTable(['Keterangan', 'Jumlah'], [
                ['Baris diperiksa (s.d. id '.$afterFirstRun->last()->id.')', 5],
                ['Baris diubah', 0],
                ['Nilai disembunyikan', 0],
            ])
            ->assertSuccessful();

        $this->assertEquals($afterFirstRun, DB::table('audit_logs')->orderBy('id')->get());
    }

    public function test_execute_without_backup_confirmation_is_refused_when_non_interactive(): void
    {
        $rows = $this->seedLegacyRows();

        $this->artisan('audit:scrub-sensitive', ['--execute' => true, '--no-interaction' => true])
            ->expectsOutputToContain('--backup-confirmed')
            ->assertFailed();

        $this->assertSame('7371010101010001', $rows['mustahik']->fresh()->old_values['nik']);
        $this->assertSame(0, AuditLog::query()->where('event', AuditSensitiveScrubService::EVENT)->count());
    }

    public function test_execute_asks_for_backup_confirmation_when_interactive(): void
    {
        $rows = $this->seedLegacyRows();

        $this->artisan('audit:scrub-sensitive --execute')
            ->expectsConfirmation('Backup tabel audit_logs sudah dibuat?', 'no')
            ->assertFailed();

        $this->assertSame('7371010101010001', $rows['mustahik']->fresh()->old_values['nik']);

        $this->artisan('audit:scrub-sensitive --execute')
            ->expectsConfirmation('Backup tabel audit_logs sudah dibuat?', 'yes')
            ->assertSuccessful();

        $this->assertSame(self::MASK, $rows['mustahik']->fresh()->old_values['nik']);
    }

    public function test_processes_every_row_across_chunk_boundaries(): void
    {
        config(['audit.scrub_chunk_size' => 2]);

        $ids = collect(range(1, 5))->map(fn (int $i) => $this->legacyRow(['phone' => "08123{$i}"], null)->id);

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertSuccessful();

        foreach ($ids as $id) {
            $this->assertSame(['phone' => self::MASK], AuditLog::query()->find($id)->old_values);
        }

        $trail = AuditLog::query()->where('event', AuditSensitiveScrubService::EVENT)->sole();
        $this->assertSame(5, $trail->new_values['rows_scanned']);
        $this->assertSame(5, $trail->new_values['rows_affected']);
    }

    public function test_outcome_is_logged_to_cron_with_counts_only(): void
    {
        $this->seedLegacyRows();
        Log::spy();
        Log::shouldReceive('channel')->andReturnSelf();

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertSuccessful();

        Log::shouldHaveReceived('channel')->with('cron')->atLeast()->once();
        Log::shouldHaveReceived('info')->withArgs(function (string $message, array $context) {
            return str_contains($message, '[AuditSensitiveScrubService] => SCRUB =>')
                && str_contains($message, '=> scrub : SUCCESS')
                && ! empty($context['trace_id'])
                && $context['rows_affected'] === 2
                && $context['fields_masked'] === 5
                && ! str_contains(json_encode($context), '7371010101010001');
        })->once();
    }

    public function test_failure_logs_urgent_keeps_committed_chunks_and_rerun_finishes(): void
    {
        config(['audit.scrub_chunk_size' => 2]);
        $ids = collect(range(1, 3))->map(fn (int $i) => $this->legacyRow(['nik' => "73710{$i}"], null)->id);

        DB::unprepared("CREATE TRIGGER fail_scrub BEFORE UPDATE ON audit_logs WHEN NEW.id = {$ids[2]} BEGIN SELECT RAISE(ABORT, 'boom'); END;");

        Log::spy();
        Log::shouldReceive('channel')->andReturnSelf();

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertFailed();

        Log::shouldHaveReceived('channel')->with('urgent')->once();
        Log::shouldHaveReceived('error')->withArgs(
            fn (string $message, array $context) => str_contains($message, '=> scrubChunk : FAILED')
                && ($context['source'] ?? null) === 'cron'
                && $context['rows_affected'] === 2
        )->once();

        $this->assertSame(['nik' => self::MASK], AuditLog::query()->find($ids[0])->old_values);
        $this->assertSame(['nik' => self::MASK], AuditLog::query()->find($ids[1])->old_values);
        $this->assertSame(['nik' => '737103'], AuditLog::query()->find($ids[2])->old_values);
        $this->assertSame(2, AuditLog::query()->where('event', AuditSensitiveScrubService::EVENT)->sole()->new_values['rows_affected']);

        DB::unprepared('DROP TRIGGER fail_scrub');

        $this->artisan('audit:scrub-sensitive --execute --backup-confirmed')->assertSuccessful();

        $this->assertSame(['nik' => self::MASK], AuditLog::query()->find($ids[2])->old_values);
    }
}
