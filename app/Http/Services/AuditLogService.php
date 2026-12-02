<?php

namespace App\Http\Services;

use App\Models\AuditLog\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;

/** FR-AUD-03: listing + filter untuk UI Audit Trail. Read-only (FR-AUD-04). */
class AuditLogService
{
    /**
     * @param  array{actor_id?: int|null, subject_user_id?: int|null, auditable_type?: string|null, event?: string|null, organization_unit_id?: int|null, date_from?: string|null, date_to?: string|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = AuditLog::query()->with(['actor', 'subjectUser', 'organizationUnit']);

        if (filled($filters['actor_id'] ?? null)) {
            $query->where('actor_id', $filters['actor_id']);
        }

        if (filled($filters['subject_user_id'] ?? null)) {
            $query->where('subject_user_id', $filters['subject_user_id']);
        }

        if (filled($filters['auditable_type'] ?? null)) {
            $query->where('auditable_type', $filters['auditable_type']);
        }

        if (filled($filters['event'] ?? null)) {
            $query->where('event', $filters['event']);
        }

        if (filled($filters['organization_unit_id'] ?? null)) {
            $query->where('organization_unit_id', $filters['organization_unit_id']);
        }

        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];

            $query->where(function ($query) use ($search) {
                $query->where('actor_name', 'like', "%{$search}%")
                    ->orWhere('subject_user_name', 'like', "%{$search}%")
                    ->orWhere('auditable_id', $search);
            });
        }

        return $query->orderByDesc('created_at')->paginate($size, ['*'], 'page', $page);
    }
}
