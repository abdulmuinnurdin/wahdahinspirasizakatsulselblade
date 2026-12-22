<?php

namespace App\Http\Services;

use App\Models\User;
use App\Models\UserActivityLog\UserActivityLog;
use App\Models\UserActivityLog\UserActivityLogCompleted;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Listing + filter tab "Aktivitas User" di menu Audit Trail (.prd/feature/09-audit-trail.md
 * FR-ACT-06/07). Read-only: tidak ada method tulis (BR-ACT-02, AC-ACT-10).
 */
class UserActivityLogService
{
    public function __construct(private OrganizationUnitAccessService $accessService) {}

    /**
     * Tanggal filter dibaca sebagai tanggal lokal user (config api-format.timezone, sama dengan
     * `created_at_formatted`), lalu diubah ke rentang waktu penyimpanan supaya index
     * `created_at` tetap terpakai (tanpa whereDate()).
     *
     * Tanpa date_from/date_to, hanya `administration.audit_default_days` hari terakhir yang
     * dimuat (FR-ACT-06). Pengecualian: filter trace_id (tautan dari Perubahan Data) tidak
     * diberi rentang default, karena Perubahan Data yang ditautkan bisa lebih tua dari 7 hari
     * dan kolom trace_id sudah ber-index.
     *
     * `source` = `archive` membaca arsip `user_activity_logs_completed` (FR-ACT-08) dengan
     * scope unit dan filter yang sama. Arsip juga tanpa rentang default: isinya selalu lebih
     * tua dari masa simpan, jadi rentang 7 hari terakhir pasti kosong.
     *
     * @param  array{source?: string|null, user_id?: int|null, category?: string|null, activity?: string|null, menu_key?: string|null, result?: string|null, organization_unit_id?: int|null, date_from?: string|null, date_to?: string|null, trace_id?: string|null, search?: string|null}  $filters
     */
    public function list(User $viewer, array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->filteredQuery($viewer, $filters)->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Query yang sama untuk listing dan export Excel (App\Exports\UserActivityLogExport,
     * §25 D-07): scope unit viewer + filter + urutan terbaru. Aturan tanggal sama dengan list().
     *
     * @param  array{user_id?: int|null, category?: string|null, activity?: string|null, menu_key?: string|null, result?: string|null, organization_unit_id?: int|null, date_from?: string|null, date_to?: string|null, trace_id?: string|null, search?: string|null}  $filters
     * @return Builder<UserActivityLog>
     */
    public function filteredQuery(User $viewer, array $filters): Builder
    {
        $model = ($filters['source'] ?? null) === 'archive' ? UserActivityLogCompleted::class : UserActivityLog::class;
        $query = $model::query()->with(['user', 'organizationUnit']);

        $this->scopeToViewer($query, $viewer);

        foreach (['user_id', 'category', 'activity', 'result', 'organization_unit_id', 'trace_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        // Prefix match: "donatur" menemukan donatur.index, donatur.show, dst. dan tetap memakai index menu_key.
        if (filled($filters['menu_key'] ?? null)) {
            $query->where('menu_key', 'like', $filters['menu_key'].'%');
        }

        $this->applyDateRange($query, $filters);

        if (filled($filters['search'] ?? null)) {
            $search = '%'.$filters['search'].'%';

            $query->where(function (Builder $query) use ($search) {
                $query->where('user_name', 'like', $search)
                    ->orWhere('activity', 'like', $search)
                    ->orWhere('menu_key', 'like', $search)
                    ->orWhere('route', 'like', $search)
                    ->orWhere('ip_address', 'like', $search);
            });
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Rentang default (dalam tanggal lokal) yang dipakai saat tidak ada filter tanggal; juga
     * dipakai halaman Blade untuk mengisi nilai awal input tanggal.
     *
     * @return array{date_from: string, date_to: string}
     */
    public static function defaultDateRange(): array
    {
        $today = CarbonImmutable::now(config('api-format.timezone'));

        return [
            'date_from' => $today->subDays(max(config('administration.audit_default_days'), 1) - 1)->toDateString(),
            'date_to' => $today->toDateString(),
        ];
    }

    /** @param  Builder<UserActivityLog>  $query */
    private function applyDateRange(Builder $query, array $filters): void
    {
        $from = $filters['date_from'] ?? null;
        $to = $filters['date_to'] ?? null;

        if ($from === null && $to === null && (filled($filters['trace_id'] ?? null) || ($filters['source'] ?? null) === 'archive')) {
            return;
        }

        if ($from === null && $to === null) {
            $from = self::defaultDateRange()['date_from'];
        }

        $timezone = config('api-format.timezone');
        $storage = config('app.timezone');

        if ($from !== null) {
            $query->where('created_at', '>=', CarbonImmutable::parse($from, $timezone)->startOfDay()->setTimezone($storage));
        }

        if ($to !== null) {
            $query->where('created_at', '<', CarbonImmutable::parse($to, $timezone)->addDay()->startOfDay()->setTimezone($storage));
        }
    }

    /**
     * BR-ACT-15/16, sama persis dengan AuditLogService::scopeToViewer(): scope ALL melihat
     * semua termasuk baris tanpa unit; selain ALL hanya unit sendiri + turunannya, dan baris
     * tanpa unit tidak pernah cocok dengan whereIn. Filter organization_unit_id ditumpuk
     * (AND) di atas batas ini, jadi tidak bisa dipakai keluar dari scope.
     *
     * @param  Builder<UserActivityLog>  $query
     */
    private function scopeToViewer(Builder $query, User $viewer): void
    {
        if ($this->accessService->hasAllScope($viewer)) {
            return;
        }

        $query->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($viewer)->all());
    }
}
