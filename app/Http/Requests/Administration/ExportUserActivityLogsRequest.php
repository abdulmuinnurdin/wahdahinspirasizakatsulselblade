<?php

namespace App\Http\Requests\Administration;

use App\Models\UserActivityLog\UserActivityLog;
use Illuminate\Validation\Rule;

/** Export Excel tab "Aktivitas User" (FR-ACT-07, §25 D-07); filter sama dengan ListUserActivityLogsRequest. */
class ExportUserActivityLogsRequest extends ExportAuditTrailRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('export', UserActivityLog::class) ?? false;
    }

    /** Aturan validasi filter khusus export Aktivitas. */
    protected function filterRules(): array
    {
        return [
            'filter.user_id' => ['nullable', 'integer', 'min:1'],
            'filter.category' => ['nullable', Rule::in(UserActivityLog::CATEGORIES)],
            'filter.activity' => ['nullable', 'string', 'max:100'],
            'filter.menu_key' => ['nullable', 'string', 'max:100'],
            'filter.result' => ['nullable', Rule::in(UserActivityLog::RESULTS)],
            'filter.organization_unit_id' => ['nullable', 'integer', 'min:1'],
            'filter.trace_id' => ['nullable', 'uuid'],
            'filter.search' => ['nullable', 'string', 'max:100'],
        ];
    }

    protected function integerFilters(): array
    {
        return ['user_id', 'organization_unit_id'];
    }

    protected function stringFilters(): array
    {
        return ['category', 'activity', 'menu_key', 'result', 'trace_id', 'search'];
    }
}
