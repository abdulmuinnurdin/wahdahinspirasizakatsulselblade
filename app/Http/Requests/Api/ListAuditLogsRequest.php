<?php

namespace App\Http\Requests\Api;

use App\Models\AuditLog\AuditLog;
use Illuminate\Validation\Rule;

/**
 * Query parameter GET /api/v1/audit-logs (FR-AUD-03/04, FR-ACT-08). Untuk saat ini hanya
 * `filter[source]` yang divalidasi ketat (sama dengan /user-activity-logs): nilai selain
 * `live`/`archive` ditolak 400, supaya salah ketik tidak diam-diam membaca data aktif. Hak akses
 * dicek di sini (sebelum validasi), supaya user tanpa `audit-log.view` selalu 403.
 */
class ListAuditLogsRequest extends JsonApiQueryRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', AuditLog::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.source' => ['nullable', Rule::in(['live', 'archive'])],
        ];
    }

    /** Sumber data yang sudah divalidasi: `archive` atau null (data aktif). */
    public function source(): ?string
    {
        return $this->string('filter.source')->toString() === 'archive' ? 'archive' : null;
    }
}
