<?php

namespace App\Http\Services;

use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Campaign/Kegiatan (docs/prd/feature/16-program-management.md §3.8, FR-PRG-04). list()
 * di-scope lewat Program induk (BR-PRG-13). create()/update() diaudit di dalam
 * transaction yang sama (data finansial: target_amount), pola ProgramService.
 */
class ProgramCampaignService
{
    protected $headerLog = '[ProgramCampaignService] => ';

    protected $channelLog = 'frontend';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private AuditService $auditService,
    ) {}

    /**
     * Daftar Campaign (paginate) dari Program di unit yang boleh diakses user.
     *
     * @param  array{program_id?: int|string|null, status?: string|null, search?: string|null}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $accessibleUnitIds = $this->accessService->accessibleUnitIds($user);

        $query = ProgramCampaign::query()
            ->whereHas('program', fn ($query) => $query->whereIn('organization_unit_id', $accessibleUnitIds));

        if (array_key_exists('program_id', $filters) && filled($filters['program_id'])) {
            $query->where('program_id', $filters['program_id']);
        }

        if (array_key_exists('status', $filters) && filled($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('name', 'like', "%{$filters['search']}%");
        }

        return $query->latest('id')->paginate($size, ['*'], 'page', $page);
    }

    public function show(ProgramCampaign $campaign): ProgramCampaign
    {
        return $campaign;
    }

    /** Membuat Campaign beserta Audit Trail. Status default-nya planned. */
    public function create(array $attributes): ProgramCampaign
    {
        $traceId = TraceId::current();

        $attributes['status'] ??= ProgramCampaign::STATUS_PLANNED;

        $campaign = TransactionRetry::run(function () use ($attributes) {
            $campaign = ProgramCampaign::query()->create($attributes);

            $this->auditService->log('program_campaign.created', $campaign, null, $campaign->getAttributes());

            return $campaign;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_campaign_id' => $campaign->id, 'program_id' => $campaign->program_id]
        );

        return $campaign->fresh();
    }

    /** Mengubah Campaign beserta Audit Trail. Campaign tidak bisa dipindah ke Program lain. */
    public function update(ProgramCampaign $campaign, array $attributes): ProgramCampaign
    {
        $traceId = TraceId::current();

        unset($attributes['program_id']);

        $campaign = TransactionRetry::run(function () use ($campaign, $attributes) {
            $campaign->update($attributes);
            $changes = $campaign->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                $old = array_intersect_key($campaign->getPrevious(), $changes);
                $this->auditService->log('program_campaign.updated', $campaign, $old, $changes);
            }

            return $campaign;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_campaign_id' => $campaign->id]
        );

        return $campaign->fresh();
    }
}
