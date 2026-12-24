<?php

namespace App\Support;

use Illuminate\Support\Arr;

/**
 * BR-ACT-09 (docs/prd/feature/09-audit-trail.md): nilai field sensitif (config/audit.php) tidak
 * disimpan dan tidak ditampilkan di Audit Trail, cukup keterangan bahwa field itu berubah.
 * Nomor rekening (§25 D-11) disimpan tersamar, hanya 4 digit terakhir (mis. `****1234`),
 * supaya perubahannya tetap bisa dibaca tanpa nomor utuh.
 */
final class AuditSensitiveData
{
    public const MASK = '[HIDDEN]';

    public const LAST_FOUR_PREFIX = '****';

    private const LAST_FOUR_LENGTH = 4;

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

        foreach (self::lastFourFields() as $field) {
            if (isset($values[$field])) {
                $values[$field] = self::lastFour((string) $values[$field]);
            }
        }

        return $values;
    }

    /**
     * `7123456789` → `****6789`. Nilai yang sudah tersamar tidak berubah (idempotent, aman
     * untuk audit:scrub-sensitive). Nomor 4 karakter atau kurang disamarkan seluruhnya,
     * karena 4 karakter terakhirnya sama dengan nomor utuh.
     */
    public static function lastFour(string $value): string
    {
        $compact = preg_replace('/[\s\-.]+/', '', $value) ?? $value;
        $digits = str_starts_with($compact, self::LAST_FOUR_PREFIX)
            ? substr($compact, strlen(self::LAST_FOUR_PREFIX))
            : $compact;

        if (mb_strlen($compact) <= self::LAST_FOUR_LENGTH || $digits === '') {
            return self::LAST_FOUR_PREFIX;
        }

        return self::LAST_FOUR_PREFIX.mb_substr($digits, -self::LAST_FOUR_LENGTH);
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

    /** @return array<int, string> */
    private static function lastFourFields(): array
    {
        return config('audit.last_four_fields', []);
    }
}
