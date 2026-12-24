<?php

namespace App\Http\Services;

use App\Contracts\CampaignDonationSource;
use App\Models\AnnualGoal\AnnualGoal;
use App\Models\OrganizationUnitClosure\OrganizationUnitClosure;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Dashboard Monitoring Program (docs/prd/feature/16-program-management.md FR-PRG-10). Hanya baca.
 *
 * Definisi angka:
 * - Diajukan    = semua SPP, apa pun statusnya (termasuk yang ditolak).
 * - Disetujui   = SPP `approved` + `disbursed` (yang sudah cair pasti pernah disetujui).
 * - Tersalurkan = SPP `disbursed`.
 * - % Penyaluran = Tersalurkan / Donasi Diterima; null kalau donasi 0 (tidak terdefinisi).
 * - % Capaian    = Tersalurkan / target Goals Tahunan; null kalau Goals tanpa target.
 *
 * Scope (BR-PRG-13) mengikuti unit pemilik Program. Semua SPP di bawah Program yang
 * terlihat ikut dihitung walau diajukan unit lain, supaya total per Program utuh.
 */
class ProgramMonitoringService
{
    private const AMOUNT_COLUMNS = ['submitted', 'approved', 'disbursed'];

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private CampaignDonationSource $donationSource,
    ) {}

    /**
     * Monitoring per Program untuk satu halaman, ditambah ringkasan dari seluruh hasil filter.
     *
     * @param  array{year?: int|null, cluster_id?: int|null, field_id?: int|null, organization_unit_id?: int|null, search?: string|null}  $filters
     * @return array{programs: LengthAwarePaginator, summary: array<string, mixed>}
     */
    public function overview(User $user, array $filters, int $size, int $page): array
    {
        $query = $this->filteredPrograms($user, $filters);

        $programs = (clone $query)
            ->with(['annualGoal:id,year,name,target_amount', 'cluster:id,name', 'field:id,name', 'organizationUnit:id,name'])
            ->latest('id')
            ->paginate($size, ['*'], 'page', $page);

        $pageIds = $programs->getCollection()->modelKeys();
        $amounts = $this->disbursementTotals($pageIds, 'program_campaigns.program_id');
        $donations = $this->donationsByProgram($pageIds);

        $programs->getCollection()->each(fn (Program $program) => $program->setAttribute('monitoring', $this->metrics(
            $amounts->get($program->id),
            $donations[$program->id] ?? 0.0,
            $program->annualGoal?->target_amount,
        )));

        return ['programs' => $programs, 'summary' => $this->summary($query, $filters['year'] ?? null)];
    }

    /** Rollup per Campaign untuk satu Program. @return Collection<int, ProgramCampaign> */
    public function campaigns(Program $program): Collection
    {
        $campaigns = $program->campaigns()->latest('id')->get();
        $amounts = $this->disbursementTotals([$program->id], 'program_campaigns.id');
        $donations = $this->donationSource->totalsByCampaign($campaigns->modelKeys());
        $goalTarget = $program->annualGoal()->value('target_amount');

        return $campaigns->each(fn (ProgramCampaign $campaign) => $campaign->setAttribute('monitoring', $this->metrics(
            $amounts->get($campaign->id),
            $donations[$campaign->id] ?? 0.0,
            $goalTarget,
        )));
    }

    public function donationAvailable(): bool
    {
        return $this->donationSource->isAvailable();
    }

    /** Query Program sesuai scope user dan filter. Filter unit mencakup semua unit di bawahnya. */
    private function filteredPrograms(User $user, array $filters): Builder
    {
        $query = Program::query()->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user));

        if (filled($filters['year'] ?? null)) {
            $query->whereHas('annualGoal', fn (Builder $query) => $query->where('year', $filters['year']));
        }

        foreach (['cluster_id', 'field_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        // Memilih Wilayah berarti Wilayah itu beserta seluruh unit di bawahnya.
        if (filled($filters['organization_unit_id'] ?? null)) {
            $query->whereIn('organization_unit_id', OrganizationUnitClosure::query()
                ->where('ancestor_id', $filters['organization_unit_id'])
                ->select('descendant_id'));
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('program_code', 'like', "%{$search}%"));
        }

        return $query;
    }

    /** Total seluruh Program hasil filter, bukan hanya halaman tabel yang sedang tampil. */
    private function summary(Builder $query, ?int $year): array
    {
        $programIds = (clone $query)->pluck('id')->all();
        $amounts = $this->disbursementTotals($programIds, 'program_campaigns.program_id');
        $goal = $year !== null ? AnnualGoal::query()->where('year', $year)->first() : null;

        $total = (object) collect(self::AMOUNT_COLUMNS)
            ->mapWithKeys(fn (string $column) => [$column => $amounts->sum(fn ($row) => (float) $row->{$column})])
            ->all();

        return [
            'program_count' => count($programIds),
            'annual_goal' => $goal,
            'metrics' => $this->metrics($total, array_sum($this->donationsByProgram($programIds)), $goal?->target_amount),
        ];
    }

    /**
     * Total SPP yang diajukan, disetujui, dan dicairkan, dikelompokkan menurut kolom $groupBy.
     *
     * @param  array<int, int>  $programIds
     * @param  'program_campaigns.id'|'program_campaigns.program_id'  $groupBy
     * @return Collection<int, object> dikunci oleh nilai kolom $groupBy
     */
    private function disbursementTotals(array $programIds, string $groupBy): Collection
    {
        if ($programIds === []) {
            return collect();
        }

        $approved = [ProgramDisbursement::STATUS_APPROVED, ProgramDisbursement::STATUS_DISBURSED];

        return ProgramDisbursement::query()
            ->join('program_campaigns', 'program_campaigns.id', '=', 'program_disbursements.campaign_id')
            ->whereIn('program_campaigns.program_id', $programIds)
            ->groupBy($groupBy)
            ->select("{$groupBy} as group_id")
            ->selectRaw('SUM(program_disbursements.requested_amount) as submitted')
            ->selectRaw('SUM(CASE WHEN program_disbursements.status IN (?, ?) THEN program_disbursements.requested_amount ELSE 0 END) as approved', $approved)
            ->selectRaw('SUM(CASE WHEN program_disbursements.status = ? THEN program_disbursements.requested_amount ELSE 0 END) as disbursed', [ProgramDisbursement::STATUS_DISBURSED])
            ->toBase()
            ->get()
            ->keyBy('group_id');
    }

    /**
     * Total donasi per Program, dijumlahkan dari Campaign-campaign miliknya.
     *
     * @param  array<int, int>  $programIds
     * @return array<int, float> program_id => total donasi
     */
    private function donationsByProgram(array $programIds): array
    {
        if ($programIds === [] || ! $this->donationSource->isAvailable()) {
            return [];
        }

        $programByCampaign = ProgramCampaign::query()->whereIn('program_id', $programIds)->pluck('program_id', 'id');
        $totals = [];

        foreach ($this->donationSource->totalsByCampaign($programByCampaign->keys()->all()) as $campaignId => $amount) {
            $programId = $programByCampaign[$campaignId];
            $totals[$programId] = ($totals[$programId] ?? 0.0) + (float) $amount;
        }

        return $totals;
    }

    /**
     * Menyusun angka monitoring: nominal, persentase tersalur terhadap donasi, dan capaian
     * terhadap target Goals.
     *
     * @return array<string, string|float|null>
     */
    private function metrics(?object $amounts, float $donation, string|float|null $goalTarget): array
    {
        $disbursed = (float) ($amounts->disbursed ?? 0);

        return [
            'donation_amount' => $this->money($donation),
            'submitted_amount' => $this->money((float) ($amounts->submitted ?? 0)),
            'approved_amount' => $this->money((float) ($amounts->approved ?? 0)),
            'disbursed_amount' => $this->money($disbursed),
            'distribution_percentage' => $this->percentage($disbursed, $donation),
            'goal_achievement_percentage' => $this->percentage($disbursed, (float) $goalTarget),
        ];
    }

    private function money(float $amount): string
    {
        return number_format($amount, 2, '.', '');
    }

    private function percentage(float $part, float $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 2) : null;
    }
}
