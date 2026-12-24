<?php

namespace App\Console\Commands;

use App\Http\Services\AuditArchiveService;
use App\Support\TraceId;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * FR-ACT-08 / BR-ACT-13 (docs/prd/feature/09-audit-trail.md): dijadwalkan harian di
 * routes/console.php. Memindahkan log yang melewati masa simpan ke tabel `_completed`.
 * Aman dijalankan ulang; batch yang gagal rollback utuh dan diulang oleh run berikutnya.
 */
class ArchiveAuditLogsCommand extends Command
{
    protected $signature = 'audit:archive
        {--dry-run : Hanya menghitung baris yang akan dipindah, tanpa mengubah data}';

    protected $description = 'Pindahkan Audit Trail dan aktivitas user yang melewati masa simpan ke tabel arsip (_completed)';

    protected $headerLog = '[ArchiveAuditLogsCommand] => ';

    protected $channelLog = 'cron';

    public function handle(AuditArchiveService $service): int
    {
        $traceId = TraceId::generate();
        $dryRun = (bool) $this->option('dry-run');

        try {
            $result = $service->archive($dryRun);
        } catch (InvalidArgumentException $e) {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'HANDLE => '.$traceId.' => archive : INVALID_CONFIG',
                ['trace_id' => $traceId, 'error' => $e->getMessage()]
            );

            Log::channel('urgent')->error(
                $this->headerLog.'HANDLE => '.$traceId.' => archive : INVALID_CONFIG',
                ['trace_id' => $traceId, 'source' => $this->channelLog, 'error' => $e->getMessage()]
            );

            $this->error('Dibatalkan: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info(($dryRun ? 'Mode DRY-RUN: tidak ada data yang diubah. ' : '')
            .'Batas arsip: created_at < '.$result['cutoff'].' ('.$result['retention_days'].' hari), batch '.$result['chunk_size'].' baris.');

        $this->table(
            ['Tabel', 'Melewati masa simpan', 'Dipindah', 'Batch', 'Status'],
            collect($result['tables'])->map(fn (array $stats, string $table) => [
                $table,
                $stats['eligible'],
                $stats['moved'],
                $stats['batches'],
                $stats['failed'] ? 'GAGAL' : 'OK',
            ])->values()->all(),
        );

        if ($service->hasFailure($result)) {
            $this->error('Sebagian batch gagal (trace_id '.$traceId.'). Batch yang sudah selesai tetap tersimpan; jalankan ulang untuk melanjutkan.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
