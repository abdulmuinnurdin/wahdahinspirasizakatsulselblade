<?php

namespace App\Http\Services;

use App\Models\AuditLog\AuditLog;
use App\Models\AuditLog\AuditLogCompleted;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/** FR-AUD-03: listing + filter untuk UI Audit Trail. Read-only (FR-AUD-04). */
class AuditLogService
{
    public function __construct(private OrganizationUnitAccessService $accessService) {}

    /**
     * `source` = `archive` membaca arsip `audit_logs_completed` (FR-ACT-08) dengan scope unit,
     * filter, dan serializer yang sama; selain itu tabel aktif.
     *
     * @param  array{source?: string|null, actor_id?: int|null, subject_user_id?: int|null, auditable_type?: string|null, event?: string|null, organization_unit_id?: int|null, date_from?: string|null, date_to?: string|null, trace_id?: string|null, search?: string|null}  $filters
     */
    public function list(User $viewer, array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->filteredQuery($viewer, $filters)->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Query yang sama untuk listing dan export Excel (App\Exports\AuditLogExport, §25 D-07):
     * scope unit viewer + filter + urutan terbaru. `id` ikut diurutkan supaya chunk export
     * tidak melompati/menggandakan baris dengan created_at sama.
     *
     * @param  array{actor_id?: int|null, subject_user_id?: int|null, auditable_type?: string|null, event?: string|null, organization_unit_id?: int|null, date_from?: string|null, date_to?: string|null, trace_id?: string|null, search?: string|null}  $filters
     * @return Builder<AuditLog>
     */
    public function filteredQuery(User $viewer, array $filters): Builder
    {
        $model = ($filters['source'] ?? null) === 'archive' ? AuditLogCompleted::class : AuditLog::class;
        $query = $model::query()->with(['actor', 'subjectUser', 'organizationUnit']);

        $this->scopeToViewer($query, $viewer);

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

        // Tautan dari tab Aktivitas User (FR-ACT-06): Perubahan Data dalam request yang sama.
        if (filled($filters['trace_id'] ?? null)) {
            $query->where('trace_id', $filters['trace_id']);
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

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * BR-ACT-15/16: log terlihat oleh Unit Pemilik Log dan unit di atasnya, yaitu viewer
     * yang accessibleUnitIds()-nya (unit sendiri + turunan) memuat unit log itu. Scope ALL
     * melihat semua, termasuk baris tanpa unit; selain ALL, baris tanpa unit tidak tampil
     * karena whereIn tidak pernah cocok dengan NULL. Filter organization_unit_id ditumpuk
     * (AND) di atas batas ini, jadi tidak bisa dipakai keluar dari scope.
     *
     * @param  Builder<AuditLog>  $query
     */
    private function scopeToViewer(Builder $query, User $viewer): void
    {
        if ($this->accessService->hasAllScope($viewer)) {
            return;
        }

        $query->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($viewer)->all());
    }
}
