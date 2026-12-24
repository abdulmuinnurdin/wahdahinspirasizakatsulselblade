<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\ProgramDisbursement\ProgramDisbursement;
use App\Models\ProgramDisbursementApproval\ProgramDisbursementApproval;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * SPP — Surat Permintaan Pencairan (docs/prd/feature/16-program-management.md §3.9, FR-PRG-05/06).
 * Alur approval didelegasikan ke ProgramDisbursementApprovalService.
 *
 * - Unit pengaju (BR-PRG-06) diambil dari user_access user login, BUKAN input bebas:
 *   1 unit -> otomatis; >1 unit -> wajib pilih salah satu unit MILIKNYA sendiri.
 * - Edit hanya selama `submitted` (belum ada keputusan approver sama sekali) — lebih
 *   ketat dari BR-PRG-14 supaya nominal tidak berubah setelah sebagian approver setuju.
 */
class ProgramDisbursementService
{
    protected $headerLog = '[ProgramDisbursementService] => ';

    protected $channelLog = 'frontend';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private AuditService $auditService,
        private ProgramDisbursementApprovalService $approvalService,
    ) {}

    /**
     * Daftar SPP (paginate) di unit yang boleh diakses user, dengan tanda apakah menunggu
     * keputusannya.
     *
     * @param  array{status?: array<int, string>|null, campaign_id?: int|string|null, awaiting_me?: bool, search?: string|null}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $accessibleUnitIds = $this->accessService->accessibleUnitIds($user);

        $query = ProgramDisbursement::query()
            ->whereIn('organization_unit_id', $accessibleUnitIds)
            ->with(['campaign:id,name', 'organizationUnit:id,name', 'currentTierOrganizationUnit:id,name',
                'asnafCategory:id,name', 'fundSource:id,name', 'distributionType:id,name'])
            ->withExists(['approvals as awaiting_current_user' => fn (Builder $query) => $this->awaitingUser($query, $user)]);

        if (! empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }

        if (array_key_exists('campaign_id', $filters) && filled($filters['campaign_id'])) {
            $query->where('campaign_id', $filters['campaign_id']);
        }

        if (! empty($filters['awaiting_me'])) {
            $query->whereHas('approvals', fn (Builder $query) => $this->awaitingUser($query, $user));
        }

        if (array_key_exists('search', $filters) && filled($filters['search'])) {
            $query->where('disbursement_code', 'like', "%{$filters['search']}%");
        }

        return $query->latest('id')->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Memuat relasi untuk halaman detail SPP, termasuk riwayat approval dan nama user yang sudah
     * dihapus.
     */
    public function show(ProgramDisbursement $disbursement, User $user): ProgramDisbursement
    {
        return $disbursement->load([
            'campaign:id,name', 'organizationUnit:id,name', 'currentTierOrganizationUnit:id,name',
            'asnafCategory:id,name', 'fundSource:id,name', 'distributionType:id,name',
            // withTrashed hanya untuk tampilan (§25 D-10): relasi di model sengaja tidak
            // withTrashed supaya Notifikasi tidak terkirim ke Akun Terhapus.
            'submittedBy' => fn ($query) => $query->withTrashed()->select('id', 'name', 'deleted_at'),
            'disbursedBy' => fn ($query) => $query->withTrashed()->select('id', 'name', 'deleted_at'),
            'approvals' => fn ($query) => $query->orderBy('tier_order')->orderBy('id'),
            'approvals.approver' => fn ($query) => $query->withTrashed()->select('id', 'name', 'deleted_at'),
            'approvals.organizationUnit:id,name',
        ])->loadExists(['approvals as awaiting_current_user' => fn (Builder $query) => $this->awaitingUser($query, $user)]);
    }

    /** Unit tempat user punya user_access aktif (kandidat unit pengaju SPP). @return Collection<int, int> */
    public function submitterUnitIds(User $user): Collection
    {
        return $user->userAccesses()->get()
            ->filter(fn ($access) => $access->isCurrentlyValid() && $access->organization_unit_id !== null)
            ->pluck('organization_unit_id')
            ->unique()
            ->values();
    }

    /**
     * Mengajukan SPP: menentukan unit pengaju, membuat kode unik, dan memulai alur approval dalam
     * satu transaction.
     */
    public function create(User $user, array $attributes): ProgramDisbursement
    {
        $traceId = TraceId::current();

        $attributes['organization_unit_id'] = $this->resolveSubmittingUnit($user, $attributes['organization_unit_id'] ?? null);
        $attributes['submitted_by'] = $user->id;
        $attributes['status'] = ProgramDisbursement::STATUS_SUBMITTED;

        $disbursement = TransactionRetry::run(function () use ($attributes) {
            $attributes['disbursement_code'] = $this->generateUniqueCode();

            $disbursement = $this->createWithCodeRetry($attributes);

            $this->auditService->log(
                'program_disbursement.created', $disbursement, null, $disbursement->getAttributes(),
                organizationUnitId: $disbursement->organization_unit_id,
            );

            $this->approvalService->startWorkflow($disbursement);

            return $disbursement;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'program_disbursement_id' => $disbursement->id, 'status' => $disbursement->status]
        );

        return $disbursement->fresh();
    }

    /** Mengubah SPP selama belum ada keputusan (status `submitted`). Setelah itu dibalas 409. */
    public function update(ProgramDisbursement $disbursement, array $attributes): ProgramDisbursement
    {
        $traceId = TraceId::current();

        unset($attributes['disbursement_code'], $attributes['campaign_id'], $attributes['organization_unit_id'], $attributes['status']);

        $updated = TransactionRetry::run(function () use ($disbursement, $attributes) {
            $locked = ProgramDisbursement::query()->lockForUpdate()->findOrFail($disbursement->id);

            if ($locked->status !== ProgramDisbursement::STATUS_SUBMITTED) {
                return false;
            }

            $locked->update($attributes);
            $changes = $locked->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                $old = array_intersect_key($locked->getPrevious(), $changes);
                $this->auditService->log(
                    'program_disbursement.updated', $locked, $old, $changes,
                    organizationUnitId: $locked->organization_unit_id,
                );
            }

            return true;
        });

        if (! $updated) {
            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.disbursement.edit_locked')),
            ]], 409));
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'program_disbursement_id' => $disbursement->id]
        );

        return $disbursement->fresh();
    }

    private function awaitingUser(Builder $query, User $user): Builder
    {
        return $query->where('approver_user_id', $user->id)
            ->where('decision', ProgramDisbursementApproval::DECISION_PENDING)
            ->whereColumn('program_disbursement_approvals.organization_unit_id', 'program_disbursements.current_tier_organization_unit_id')
            ->whereIn('program_disbursements.status', ProgramDisbursement::IN_PROGRESS_STATUSES);
    }

    /**
     * Menentukan unit pengaju dari unit milik user: otomatis kalau hanya satu, wajib dipilih kalau
     * lebih.
     */
    private function resolveSubmittingUnit(User $user, mixed $requested): int
    {
        $pointer = 'data.attributes.organization_unit_id';
        $unitIds = $this->submitterUnitIds($user);

        if ($unitIds->isEmpty()) {
            throw ValidationException::withMessages([
                $pointer => __('errors.disbursement.no_unit'),
            ]);
        }

        if (blank($requested)) {
            if ($unitIds->count() === 1) {
                return (int) $unitIds->first();
            }

            throw ValidationException::withMessages([
                $pointer => __('errors.disbursement.choose_unit'),
            ]);
        }

        if (! $unitIds->contains((int) $requested)) {
            throw ValidationException::withMessages([
                $pointer => __('errors.disbursement.unit_not_owned'),
            ]);
        }

        return (int) $requested;
    }

    private function generateUniqueCode(): string
    {
        do {
            $code = 'SPP-'.Str::padLeft((string) random_int(1, 999999), 6, '0');
        } while (ProgramDisbursement::query()->where('disbursement_code', $code)->exists());

        return $code;
    }

    /** Jaga-jaga race unique constraint (BR-PRG-02) — retry dengan kode baru. */
    private function createWithCodeRetry(array $attributes, int $attemptsLeft = 3): ProgramDisbursement
    {
        try {
            return ProgramDisbursement::query()->create($attributes);
        } catch (QueryException $exception) {
            if ($attemptsLeft <= 0 || ! str_contains($exception->getMessage(), 'disbursement_code')) {
                throw $exception;
            }

            $attributes['disbursement_code'] = $this->generateUniqueCode();

            return $this->createWithCodeRetry($attributes, $attemptsLeft - 1);
        }
    }
}
