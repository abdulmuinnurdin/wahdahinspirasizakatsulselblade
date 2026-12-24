<?php

namespace App\Exports;

use App\Http\Services\AuditLogService;
use App\Models\AuditLog\AuditLog;
use App\Models\User;
use App\Support\ApiFormat;
use App\Support\AuditSensitiveData;
use App\Support\AuditSubjectLabel;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

/**
 * Export Excel tab "Perubahan Data" (docs/prd/feature/09-audit-trail.md FR-ACT-07, §25 D-07).
 * Query = AuditLogService::filteredQuery() yang sama dengan listing (scope unit + filter
 * aktif). Nilai field sensitif tidak pernah ikut (BR-ACT-09): field-nya dibuang lewat
 * AuditSensitiveData::strip() dan hanya keterangannya yang ditulis, sama dengan panel detail
 * di halaman. Semua sel ditulis sebagai teks (StringValueBinder), jadi nilai yang diawali "="
 * tidak dijalankan sebagai formula.
 */
class AuditLogExport extends StringValueBinder implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    /**
     * @param  array<string, string|int|null>  $filters  sudah divalidasi ExportAuditLogsRequest
     */
    public function __construct(private User $viewer, private array $filters) {}

    /** @return Builder<AuditLog> */
    public function query(): Builder
    {
        return app(AuditLogService::class)->filteredQuery($this->viewer, $this->filters);
    }

    /**
     * Judul kolom sesuai bahasa aktif. Urutannya harus sama dengan map().
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            __('administration.audit_logs.created_at_column'),
            __('administration.audit_logs.actor_column'),
            __('administration.audit_logs.event_column'),
            __('administration.audit_logs.auditable_type_column'),
            __('administration.audit_logs.subject_column'),
            __('administration.audit_logs.unit_column'),
            __('administration.audit_logs.changes_column'),
            __('administration.audit_logs.sensitive_changes_column'),
            __('administration.audit_logs.reason_column'),
            __('administration.audit_logs.ip_column'),
            __('administration.audit_logs.trace_column'),
        ];
    }

    /**
     * Satu baris Excel per log. Perubahan field sensitif hanya ditulis sebagai keterangan, bukan
     * nilainya.
     *
     * @param  AuditLog  $log
     * @return list<string>
     */
    public function map($log): array
    {
        $module = AuditSubjectLabel::for($log->auditable_type) ?? '-';

        return [
            ApiFormat::datetime($log->created_at) ?? '-',
            self::actorName($log),
            $log->event,
            $log->auditable_id !== null ? "{$module} #{$log->auditable_id}" : $module,
            self::displayName($log->subject_user_name, $log->subjectUser) ?? '-',
            $log->organizationUnit?->name ?? '-',
            self::changes($log),
            implode("\n", AuditSensitiveData::notes(
                $log->old_values, $log->new_values, (int) $log->auditable_id, $log->actor_name,
            )) ?: '-',
            $log->reason ?? '-',
            $log->ip_address ?? '-',
            $log->trace_id ?? '-',
        ];
    }

    /** BR-ACT-11: tanpa Pelaku (scheduler/queue) tampil "Sistem". */
    private static function actorName(AuditLog $log): string
    {
        if ($log->actor_id === null && $log->actor_name === null) {
            return __('administration.audit_logs.system_actor');
        }

        return self::displayName($log->actor_name, $log->actor) ?? '-';
    }

    /** Nama snapshot (BR-AUD-09) + penanda "(dihapus)" kalau user-nya sudah Akun Terhapus. */
    private static function displayName(?string $snapshotName, ?User $user): ?string
    {
        if ($snapshotName === null || ! ($user?->trashed() ?? false)) {
            return $snapshotName;
        }

        return $snapshotName.' '.__('administration.audit_logs.deleted_marker');
    }

    /** Satu baris per field: "field: sebelum → sesudah", field sensitif sudah dibuang. */
    private static function changes(AuditLog $log): string
    {
        $old = AuditSensitiveData::strip($log->old_values) ?? [];
        $new = AuditSensitiveData::strip($log->new_values) ?? [];
        $lines = [];

        foreach (array_unique([...array_keys($new), ...array_keys($old)]) as $field) {
            $lines[] = $field.': '.self::value($old[$field] ?? null).' → '.self::value($new[$field] ?? null);
        }

        return $lines === [] ? '-' : implode("\n", $lines);
    }

    private static function value(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => __('administration.audit_logs.empty_value'),
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
