<?php

namespace App\Http\Requests\Administration;

use App\Models\AuditLog\AuditLog;

/** Export Excel tab "Perubahan Data" (FR-ACT-07, §25 D-07); filter sama dengan GET /api/v1/audit-logs. */
class ExportAuditLogsRequest extends ExportAuditTrailRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('export', AuditLog::class) ?? false;
    }

    /** Aturan validasi filter khusus export Perubahan Data. */
    protected function filterRules(): array
    {
        return [
            'filter.actor_id' => ['nullable', 'integer', 'min:1'],
            'filter.subject_user_id' => ['nullable', 'integer', 'min:1'],
            'filter.auditable_type' => ['nullable', 'string', 'max:255'],
            'filter.event' => ['nullable', 'string', 'max:100'],
            'filter.organization_unit_id' => ['nullable', 'integer', 'min:1'],
            'filter.trace_id' => ['nullable', 'uuid'],
            'filter.search' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function integerFilters(): array
    {
        return ['actor_id', 'subject_user_id', 'organization_unit_id'];
    }

    protected function stringFilters(): array
    {
        return ['auditable_type', 'event', 'trace_id', 'search'];
    }
}
