<?php

namespace App\Http\Services;

use App\Models\AnnualGoal\AnnualGoal;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * docs/prd/feature/16-program-management.md §2.1 — Goals Tahunan BUKAN master data biasa:
 * landing page sidebar Program meminta pilih `year` dulu (BR-PRG-04), filter `year` di
 * list() adalah cara UI itu diimplementasikan (bukan caching generik seperti
 * ProgramClusterService/ProgramFieldService — data ini bukan dropdown cascading
 * bervolume tinggi, jadi sengaja TANPA CachesMasterDataList, hindari over-engineering).
 */
class AnnualGoalService
{
    protected $headerLog = '[AnnualGoalService] => ';

    protected $channelLog = 'frontend';

    public function __construct(private readonly AuditService $auditService) {}

    /**
     * Daftar Goals Tahunan (paginate). Filter: `year`, `status`, `search`.
     *
     * @param  array{year?: int|string|null, status?: string|null, search?: string|null}  $filters
     */
    public function list(array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = AnnualGoal::query();

        if (array_key_exists('year', $filters) && $filters['year'] !== null) {
            $query->where('year', $filters['year']);
        }

        if (array_key_exists('status', $filters) && filled($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->orderByDesc('year')->paginate($size, ['*'], 'page', $page);
    }

    public function show(AnnualGoal $annualGoal): AnnualGoal
    {
        return $annualGoal;
    }

    /** Membuat Goals Tahunan beserta Audit Trail dalam satu transaction. */
    public function create(array $attributes): AnnualGoal
    {
        $traceId = TraceId::current();

        $attributes['status'] ??= AnnualGoal::STATUS_DRAFT;

        // BR-AUD-03/04: insert + audit satu transaction. Goals Tahunan tidak punya unit, jadi
        // Unit Pemilik Log jatuh ke unit assignment aktif Pelaku (AuditOwnerUnitResolver).
        $annualGoal = TransactionRetry::run(function () use ($attributes) {
            $annualGoal = AnnualGoal::query()->create($attributes);

            $this->auditService->log('annual_goal.created', $annualGoal, null, $annualGoal->getAttributes());

            return $annualGoal;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'annual_goal_id' => $annualGoal->id, 'year' => $annualGoal->year]
        );

        return $annualGoal;
    }

    /** Mengubah Goals Tahunan. Audit Trail hanya memuat field yang berubah. */
    public function update(AnnualGoal $annualGoal, array $attributes): AnnualGoal
    {
        $traceId = TraceId::current();

        $annualGoal = TransactionRetry::run(function () use ($annualGoal, $attributes) {
            $annualGoal->update($attributes);
            $changes = $annualGoal->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                // BR-ACT-10: getPrevious() = nilai sebelum update, hanya field yang berubah.
                $old = array_intersect_key($annualGoal->getPrevious(), $changes);
                $this->auditService->log('annual_goal.updated', $annualGoal, $old, $changes);
            }

            return $annualGoal;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'annual_goal_id' => $annualGoal->id]
        );

        return $annualGoal;
    }
}
