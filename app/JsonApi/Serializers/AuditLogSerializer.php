<?php

namespace App\JsonApi\Serializers;

use App\Models\AuditLog\AuditLog;
use App\Models\User;
use App\Support\ApiFormat;
use App\Support\AuditSensitiveData;
use App\Support\AuditSubjectLabel;

/** Mengubah Perubahan Data (Audit Trail) menjadi resource JSON:API bertipe `audit-logs`. */
final class AuditLogSerializer
{
    /**
     * Bentuk JSON:API satu baris Perubahan Data. Nilai field sensitif dibuang dan diganti
     * keterangan di `sensitive_changes`.
     */
    public static function resource(AuditLog $log): array
    {
        return [
            'type' => 'audit-logs',
            'id' => (string) $log->getKey(),
            'attributes' => [
                'actor_id' => $log->actor_id,
                'actor_name' => $log->actor_name,
                'actor_deleted' => self::isDeleted($log->actor),
                'actor_display_name' => self::displayName($log->actor_name, $log->actor),
                'subject_user_id' => $log->subject_user_id,
                'subject_user_name' => $log->subject_user_name,
                'subject_user_deleted' => self::isDeleted($log->subjectUser),
                'subject_user_display_name' => self::displayName($log->subject_user_name, $log->subjectUser),
                'organization_unit_id' => $log->organization_unit_id,
                'organization_unit_name' => $log->organizationUnit?->name,
                'event' => $log->event,
                'auditable_type' => $log->auditable_type,
                'auditable_type_label' => AuditSubjectLabel::for($log->auditable_type),
                'auditable_id' => $log->auditable_id,
                'old_values' => AuditSensitiveData::strip($log->old_values),
                'new_values' => AuditSensitiveData::strip($log->new_values),
                'changes' => self::changes($log),
                'sensitive_changes' => AuditSensitiveData::notes(
                    $log->old_values, $log->new_values, (int) $log->auditable_id, $log->actor_name,
                ),
                'reason' => $log->reason,
                'ip_address' => $log->ip_address,
                'trace_id' => $log->trace_id,
                'created_at' => $log->created_at?->toDateTimeString(),
                'created_at_formatted' => ApiFormat::datetime($log->created_at),
            ],
        ];
    }

    /**
     * FR-ACT-06: detail per field (sebelum → sesudah) untuk ditampilkan sebagai tabel, bukan
     * JSON mentah. Field sensitif sudah dibuang (BR-ACT-09); keterangannya ada di
     * `sensitive_changes`. Urutan field mengikuti new_values, lalu field yang hanya ada di
     * old_values (mis. data yang dihapus).
     *
     * @return list<array{field: string, old: mixed, new: mixed}>
     */
    private static function changes(AuditLog $log): array
    {
        $old = AuditSensitiveData::strip($log->old_values) ?? [];
        $new = AuditSensitiveData::strip($log->new_values) ?? [];
        $changes = [];

        foreach (array_unique([...array_keys($new), ...array_keys($old)]) as $field) {
            $changes[] = ['field' => (string) $field, 'old' => $old[$field] ?? null, 'new' => $new[$field] ?? null];
        }

        return $changes;
    }

    private static function isDeleted(?User $user): bool
    {
        return $user?->trashed() ?? false;
    }

    /** Nama snapshot (BR-AUD-09) + penanda "(dihapus)" kalau user-nya sudah Akun Terhapus. */
    private static function displayName(?string $snapshotName, ?User $user): ?string
    {
        if ($snapshotName === null || ! self::isDeleted($user)) {
            return $snapshotName;
        }

        return $snapshotName.' '.__('administration.audit_logs.deleted_marker');
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $logs): array
    {
        $result = [];

        foreach ($logs as $log) {
            $result[] = self::resource($log);
        }

        return $result;
    }
}
