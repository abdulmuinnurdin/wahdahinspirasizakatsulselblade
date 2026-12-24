<?php

namespace App\Console\Commands;

use App\Http\Services\AuditSensitiveScrubService;
use App\Support\TraceId;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * §25 D-08 / OQ-ACT-02: command sekali jalan (TIDAK dijadwalkan) untuk membersihkan nilai
 * field sensitif di baris audit_logs lama. Default dry-run; eksekusi butuh --execute dan
 * konfirmasi bahwa backup tabel audit_logs sudah dibuat.
 */
class ScrubSensitiveAuditDataCommand extends Command
{
    protected $signature = 'audit:scrub-sensitive
        {--execute : Benar-benar mengganti nilai (tanpa ini hanya dry-run)}
        {--backup-confirmed : Menyatakan backup tabel audit_logs sudah dibuat (wajib untuk --execute non-interaktif)}';

    protected $description = 'Ganti nilai field sensitif di baris Audit Trail lama menjadi [HIDDEN] (default dry-run)';

    protected $headerLog = '[ScrubSensitiveAuditDataCommand] => ';

    protected $channelLog = 'cron';

    public function handle(AuditSensitiveScrubService $service): int
    {
        $traceId = TraceId::generate();
        $execute = (bool) $this->option('execute');

        if ($execute && ! $this->backupConfirmed()) {
            Log::channel($this->channelLog)->warning(
                $this->headerLog.'HANDLE => '.$traceId.' => backupConfirmed : REFUSED',
                ['trace_id' => $traceId]
            );

            $this->error('Dibatalkan: buat backup tabel audit_logs dulu, lalu jalankan ulang dengan --backup-confirmed.');

            return self::FAILURE;
        }

        $this->info($execute ? 'Mode EKSEKUSI: nilai field sensitif diganti [HIDDEN].' : 'Mode DRY-RUN: tidak ada data yang diubah.');

        try {
            $result = $service->scrub($execute);
        } catch (Throwable $e) {
            // Detail + urgent sudah dicatat service; batch yang sudah commit aman, rerun melanjutkan.
            $this->error('Gagal: '.$e->getMessage().' (trace_id '.$traceId.'). Batch yang sudah selesai tetap tersimpan; jalankan ulang untuk melanjutkan.');

            return self::FAILURE;
        }

        $this->table(['Keterangan', 'Jumlah'], [
            ['Baris diperiksa (s.d. id '.($result['last_audit_log_id'] ?? '-').')', $result['rows_scanned']],
            [$execute ? 'Baris diubah' : 'Baris yang akan diubah', $result['rows_affected']],
            [$execute ? 'Nilai disembunyikan' : 'Nilai yang akan disembunyikan', $result['fields_masked']],
        ]);

        if ($result['fields'] !== []) {
            $this->table(['Field', 'Jumlah nilai'], collect($result['fields'])
                ->map(fn (int $count, string $field) => [$field, $count])
                ->values()
                ->all());
        }

        if (! $execute && $result['rows_affected'] > 0) {
            $this->comment('Buat backup tabel audit_logs, lalu jalankan: php artisan audit:scrub-sensitive --execute --backup-confirmed');
        }

        return self::SUCCESS;
    }

    /**
     * Memastikan backup `audit_logs` sudah ada, lewat flag `--backup-confirmed` atau pertanyaan
     * interaktif.
     */
    private function backupConfirmed(): bool
    {
        if ($this->option('backup-confirmed')) {
            return true;
        }

        // Non-interaktif (--no-interaction, cron, CI) tidak bisa ditanya: wajib pakai flag.
        if (! $this->input->isInteractive()) {
            return false;
        }

        return $this->confirm('Backup tabel audit_logs sudah dibuat?', false);
    }
}
