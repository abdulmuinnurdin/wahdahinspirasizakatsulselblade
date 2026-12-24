<?php

namespace App\Http\Services;

use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Arsip log (docs/prd/feature/09-audit-trail.md FR-ACT-08, BR-ACT-13/14): memindahkan baris
 * `audit_logs` dan `user_activity_logs` yang created_at-nya lebih tua dari
 * config('audit.retention_days') ke `{table}_completed`, config('audit.archive_chunk_size')
 * baris per batch.
 *
 * PENGECUALIAN APPEND-ONLY (BR-ACT-02): ini satu-satunya kode aplikasi yang menghapus baris
 * kedua tabel log itu, dan hanya setelah barisnya tersalin ke arsip dalam transaction yang
 * sama. Penghapusan sengaja lewat query builder (DB::table), bukan model, sehingga hook
 * append-only di model (UserActivityLog::deleting) tetap menolak delete dari kode lain.
 * Jangan meniru pola ini di tempat lain.
 *
 * Idempoten per id: id batch dipilih tanpa lock, lalu di dalam transaction baris yang masih
 * ada di tabel asal dikunci (lockForUpdate, per primary key). Id yang sudah ada di arsip
 * tidak disalin lagi, sisanya di-INSERT biasa (bukan INSERT IGNORE, yang di MySQL bisa
 * menelan error lain seperti data terpotong), lalu tepat id yang terkunci itu dihapus dari
 * tabel asal. Gagal di tengah = batch itu rollback utuh; rerun mengulang batch tersebut
 * tanpa baris ganda atau hilang. Proses lain yang memindahkan baris yang sama menunggu lock
 * lalu tidak menemukan barisnya lagi.
 */
class AuditArchiveService
{
    /** Tabel asal => tabel arsip. Urutan = urutan proses. */
    public const TABLES = [
        'audit_logs' => 'audit_logs_completed',
        'user_activity_logs' => 'user_activity_logs_completed',
    ];

    protected $headerLog = '[AuditArchiveService] => ';

    protected $channelLog = 'cron';

    /**
     * Dry-run hanya menghitung baris yang melewati batas. Tabel berikutnya tetap diproses
     * walau tabel sebelumnya gagal; kegagalan dilaporkan lewat `failed` per tabel.
     *
     * @return array{dry_run: bool, cutoff: string, retention_days: int, chunk_size: int, tables: array<string, array{eligible: int, moved: int, batches: int, failed: bool, error: string|null}>}
     */
    public function archive(bool $dryRun): array
    {
        $traceId = TraceId::current();
        $retentionDays = (int) config('audit.retention_days');
        $chunkSize = (int) config('audit.archive_chunk_size');

        if ($retentionDays < 1 || $chunkSize < 1) {
            throw new InvalidArgumentException('audit.retention_days dan audit.archive_chunk_size harus >= 1.');
        }

        $cutoff = Carbon::now()->subDays($retentionDays);
        $result = [
            'dry_run' => $dryRun,
            'cutoff' => $cutoff->toDateTimeString(),
            'retention_days' => $retentionDays,
            'chunk_size' => $chunkSize,
            'tables' => [],
        ];

        Log::channel($this->channelLog)->info(
            $this->headerLog.'ARCHIVE => '.$traceId.' => archive : RUN',
            ['trace_id' => $traceId, 'dry_run' => $dryRun, 'cutoff' => $result['cutoff'], 'retention_days' => $retentionDays, 'chunk_size' => $chunkSize]
        );

        foreach (self::TABLES as $source => $archive) {
            $result['tables'][$source] = $dryRun
                ? $this->countTable($source, $cutoff)
                : $this->moveTable($source, $archive, $cutoff, $chunkSize, $traceId);
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'ARCHIVE => '.$traceId.' => archive : '.($this->hasFailure($result) ? 'FAILED' : 'SUCCESS'),
            ['trace_id' => $traceId, 'dry_run' => $dryRun, 'cutoff' => $result['cutoff'], 'tables' => $result['tables']]
        );

        return $result;
    }

    public function hasFailure(array $result): bool
    {
        return collect($result['tables'])->contains(fn (array $table) => $table['failed']);
    }

    private function countTable(string $source, Carbon $cutoff): array
    {
        $eligible = DB::table($source)->where('created_at', '<', $cutoff)->count();

        return ['eligible' => $eligible, 'moved' => 0, 'batches' => 0, 'failed' => false, 'error' => null];
    }

    /**
     * Memindahkan baris yang lebih lama dari $cutoff ke tabel arsip per batch, satu transaction
     * per batch. Berhenti di batch pertama yang gagal; batch sebelumnya tetap tersimpan.
     */
    private function moveTable(string $source, string $archive, Carbon $cutoff, int $chunkSize, string $traceId): array
    {
        $stats = ['eligible' => DB::table($source)->where('created_at', '<', $cutoff)->count(), 'moved' => 0, 'batches' => 0, 'failed' => false, 'error' => null];
        $lastId = 0;

        while (true) {
            // Keyset per id: batch yang (karena proses lain) tidak memindahkan apa pun tetap maju.
            $ids = DB::table($source)
                ->where('created_at', '<', $cutoff)
                ->where('id', '>', $lastId)
                ->orderBy('id')
                ->limit($chunkSize)
                ->pluck('id')
                ->all();

            if ($ids === []) {
                break;
            }

            try {
                $moved = TransactionRetry::run(fn () => $this->moveBatch($source, $archive, $ids));
            } catch (Throwable $e) {
                $stats['failed'] = true;
                $stats['error'] = $e->getMessage();

                $context = ['trace_id' => $traceId, 'table' => $source, 'first_id' => $ids[0], 'last_id' => end($ids), 'moved_before_failure' => $stats['moved'], 'error' => $e->getMessage()];

                Log::channel($this->channelLog)->error(
                    $this->headerLog.'MOVETABLE => '.$traceId.' => moveBatch : FAILED',
                    $context
                );

                Log::channel('urgent')->error(
                    $this->headerLog.'MOVETABLE => '.$traceId.' => moveBatch : FAILED',
                    ['source' => $this->channelLog, ...$context]
                );

                // Batch sebelumnya sudah commit; batch ini rollback utuh dan diulang oleh rerun berikutnya.
                break;
            }

            $stats['moved'] += $moved;
            $stats['batches']++;
            $lastId = end($ids);
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'MOVETABLE => '.$traceId.' => moveTable : '.($stats['failed'] ? 'FAILED' : 'SUCCESS').': '.$stats['moved'].' rows',
            ['trace_id' => $traceId, 'table' => $source, ...$stats]
        );

        return $stats;
    }

    /**
     * Satu batch, di dalam transaction. Mengembalikan jumlah baris yang dihapus dari tabel asal.
     *
     * @param  array<int, int>  $ids
     */
    private function moveBatch(string $source, string $archive, array $ids): int
    {
        $rows = DB::table($source)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

        if ($rows->isEmpty()) {
            return 0;
        }

        $lockedIds = $rows->pluck('id')->all();
        $alreadyArchived = DB::table($archive)->whereIn('id', $lockedIds)->pluck('id')->flip();
        $archivedAt = Carbon::now()->toDateTimeString();

        $inserts = $rows
            ->reject(fn (object $row) => $alreadyArchived->has($row->id))
            ->map(fn (object $row) => [...(array) $row, 'archived_at' => $archivedAt])
            ->values()
            ->all();

        if ($inserts !== []) {
            DB::table($archive)->insert($inserts);
        }

        $deleted = DB::table($source)->whereIn('id', $lockedIds)->delete();

        if ($deleted !== count($lockedIds)) {
            // Tidak boleh terjadi (baris terkunci); rollback daripada arsip dan asal tidak sinkron.
            throw new RuntimeException("Archive {$source}: expected to delete ".count($lockedIds)." rows, deleted {$deleted}.");
        }

        return $deleted;
    }
}
