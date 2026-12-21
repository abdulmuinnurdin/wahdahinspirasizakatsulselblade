<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * BR-ACT-09 (.prd/feature/09-audit-trail.md): nilai field sensitif (config/audit.php) tidak
 * disimpan dan tidak ditampilkan di Audit Trail, cukup keterangan bahwa field itu berubah.
 */
final class AuditSensitiveData
{
    public const MASK = '[HIDDEN]';

    /** Untuk disimpan: nilai diganti penanda; null dipertahankan sebagai tanda "kosong". */
    public static function mask(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        foreach (self::fields() as $field) {
            if (isset($values[$field])) {
                $values[$field] = self::MASK;
            }
        }

        return $values;
    }

    /** Untuk ditampilkan: field sensitif dibuang, termasuk dari baris lama yang belum bertanda. */
    public static function strip(?array $values): ?array
    {
        return $values === null ? null : (Arr::except($values, self::fields()) ?: null);
    }

    /**
     * Kalimat keterangan per field sensitif yang diisi/diubah, mis.
     * "NIK pada ID 12 telah diubah oleh Admin Satu".
     *
     * @return array<int, string>
     */
    public static function notes(?array $old, ?array $new, int $recordId, ?string $actorName): array
    {
        $notes = [];

        foreach (self::fields() as $field) {
            // Field kosong di kedua sisi (mis. data dibuat tanpa NIK) bukan perubahan.
            if (! isset($old[$field]) && ! isset($new[$field])) {
                continue;
            }

            $key = $old === null ? 'sensitive_filled' : 'sensitive_changed';

            $notes[] = __("administration.audit_logs.{$key}", [
                'field' => __("administration.audit_logs.sensitive_fields.{$field}"),
                'id' => $recordId,
                'actor' => $actorName ?? __('administration.audit_logs.system_actor'),
            ]);
        }

        return $notes;
    }

    /** @return array<int, string> */
    private static function fields(): array
    {
        return config('audit.sensitive_fields');
    }
}
