<?php

namespace App\Http\Services;

use App\Models\AuditLog\AuditLog;
use App\Support\AuditSensitiveData;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * §25 D-08 / OQ-ACT-02 (docs/prd/feature/09-audit-trail.md): membersihkan nilai field sensitif
 * (config('audit.sensitive_fields')) yang masih tersimpan di old_values/new_values baris
 * audit_logs lama, sebelum BR-ACT-09 diterapkan. Ini satu-satunya pengecualian append-only
 * selain arsip: hanya nilai field sensitif yang diganti AuditSensitiveData::MASK, kolom lain
 * tidak disentuh. Aman dijalankan ulang: nilai yang sudah bertanda tidak dihitung lagi.
 */
class AuditSensitiveScrubService
{
    public const EVENT = 'audit_log.sensitive_scrubbed';

    private const COLUMNS = ['old_values', 'new_values'];

    protected $headerLog = '[AuditSensitiveScrubService] => ';

    protected $channelLog = 'cron';

    public function __construct(private AuditService $auditService) {}

    /**
     * Dry-run ($execute = false) hanya menghitung. Hasil berupa jumlah saja, tidak pernah nilai.
     *
     * @return array{executed: bool, last_audit_log_id: int|null, rows_scanned: int, rows_affected: int, fields_masked: int, fields: array<string, int>}
     */
    public function scrub(bool $execute): array
    {
        $traceId = TraceId::current();
        $chunkSize = config('audit.scrub_chunk_size');

        // Batas atas ditetapkan di awal: baris baru yang ditulis selama proses sudah bertanda.
        $lastId = AuditLog::query()->max('id');
        $result = $this->emptyResult($execute, $lastId !== null ? (int) $lastId : null);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SCRUB => '.$traceId.' => scrub : RUN',
            ['trace_id' => $traceId, 'execute' => $execute, 'chunk_size' => $chunkSize, 'last_audit_log_id' => $result['last_audit_log_id']]
        );

        if ($lastId === null) {
            return $this->finish($result, $traceId);
        }

        try {
            AuditLog::query()
                ->select(['id', ...self::COLUMNS])
                ->where('id', '<=', $lastId)
                ->chunkById($chunkSize, function (Collection $logs) use (&$result, $execute) {
                    $this->scrubChunk($logs, $execute, $result);
                });
        } catch (Throwable $e) {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'SCRUB => '.$traceId.' => scrubChunk : FAILED',
                ['trace_id' => $traceId, 'error' => $e->getMessage(), ...$this->counts($result)]
            );

            Log::channel('urgent')->error(
                $this->headerLog.'SCRUB => '.$traceId.' => scrubChunk : FAILED',
                ['trace_id' => $traceId, 'source' => $this->channelLog, 'error' => $e->getMessage(), ...$this->counts($result)]
            );

            // Batch yang sudah commit tetap dicatat jejaknya; sisanya aman diproses dengan rerun.
            $this->writeAuditTrail($result);

            throw $e;
        }

        $this->writeAuditTrail($result);

        return $this->finish($result, $traceId);
    }

    /**
     * Menyamarkan field sensitif pada satu potongan log dan menambah hitungan di $result. Tanpa
     * $execute, hanya menghitung (dry-run).
     *
     * @param  Collection<int, AuditLog>  $logs
     */
    private function scrubChunk(Collection $logs, bool $execute, array &$result): void
    {
        $updates = [];
        $chunkResult = ['rows_affected' => 0, 'fields_masked' => 0, 'fields' => []];

        foreach ($logs as $log) {
            $changes = [];

            foreach (self::COLUMNS as $column) {
                $values = $log->getAttribute($column);
                $pending = $this->pendingFields($values);

                if ($pending === []) {
                    continue;
                }

                $changes[$column] = json_encode(AuditSensitiveData::mask($values), JSON_THROW_ON_ERROR);

                foreach ($pending as $field) {
                    $chunkResult['fields'][$field] = ($chunkResult['fields'][$field] ?? 0) + 1;
                    $chunkResult['fields_masked']++;
                }
            }

            if ($changes !== []) {
                $updates[$log->id] = $changes;
                $chunkResult['rows_affected']++;
            }
        }

        if ($execute && $updates !== []) {
            TransactionRetry::run(function () use ($updates) {
                foreach ($updates as $id => $changes) {
                    // Query builder (bukan save()): hanya kolom JSON ini yang ikut di-UPDATE.
                    AuditLog::query()->whereKey($id)->update($changes);
                }
            });
        }

        // Dihitung setelah commit supaya hitungan saat gagal hanya berisi batch yang tersimpan.
        $result['rows_scanned'] += $logs->count();
        $result['rows_affected'] += $chunkResult['rows_affected'];
        $result['fields_masked'] += $chunkResult['fields_masked'];

        foreach ($chunkResult['fields'] as $field => $count) {
            $result['fields'][$field] = ($result['fields'][$field] ?? 0) + $count;
        }
    }

    /**
     * Field sensitif yang masih berisi nilai asli. Null tetap null (sama dengan
     * AuditSensitiveData::mask), yang sudah bertanda dilewati supaya rerun tidak mengubah apa pun.
     *
     * @return array<int, string>
     */
    private function pendingFields(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_filter(
            config('audit.sensitive_fields'),
            fn (string $field) => isset($values[$field]) && $values[$field] !== AuditSensitiveData::MASK,
        ));
    }

    /**
     * Auditable = baris audit_logs terakhir yang termasuk cakupan (last_audit_log_id): yang
     * diubah adalah tabel audit_logs itu sendiri, dan id itu menandai batas "baris s.d. id ini
     * sudah diperiksa". Hanya ditulis kalau benar-benar ada baris yang diubah.
     */
    private function writeAuditTrail(array $result): void
    {
        if (! $result['executed'] || $result['rows_affected'] === 0) {
            return;
        }

        $boundary = AuditLog::query()->findOrFail($result['last_audit_log_id']);

        $this->auditService->log(
            self::EVENT,
            $boundary,
            null,
            $this->counts($result),
            'Pembersihan nilai data sensitif di baris audit lama (D-08, OQ-ACT-02)',
        );
    }

    private function finish(array $result, string $traceId): array
    {
        Log::channel($this->channelLog)->info(
            $this->headerLog.'SCRUB => '.$traceId.' => scrub : SUCCESS',
            ['trace_id' => $traceId, ...$this->counts($result)]
        );

        return $result;
    }

    private function counts(array $result): array
    {
        return [
            'executed' => $result['executed'],
            'last_audit_log_id' => $result['last_audit_log_id'],
            'rows_scanned' => $result['rows_scanned'],
            'rows_affected' => $result['rows_affected'],
            'fields_masked' => $result['fields_masked'],
            'fields' => $result['fields'],
        ];
    }

    private function emptyResult(bool $execute, ?int $lastId): array
    {
        return [
            'executed' => $execute,
            'last_audit_log_id' => $lastId,
            'rows_scanned' => 0,
            'rows_affected' => 0,
            'fields_masked' => 0,
            'fields' => [],
        ];
    }
}
