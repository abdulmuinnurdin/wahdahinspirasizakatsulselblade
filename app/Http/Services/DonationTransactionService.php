<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\Program\Program;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Transaksi Penghimpunan (.prd/feature/22-penghimpunan-transaksi.md §4.5, BR-PHM-01/02/17–24/29–31).
 * Tidak ada update/delete (ADR 0003).
 */
class DonationTransactionService
{
    /**
     * @var string
     */
    protected $headerLog = '[DonationTransactionService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /** Status Campaign yang masih menerima donasi (BR-PHM-18). */
    public const OPEN_CAMPAIGN_STATUSES = [ProgramCampaign::STATUS_PLANNED, ProgramCampaign::STATUS_ONGOING];

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private OrganizationUnitService $organizationUnitService,
        private ContextSwitchingService $contextSwitchingService,
        private ReceivingAccountService $receivingAccountService,
        private DonaturCategoryService $donaturCategoryService,
        private DonationTransactionNumberService $numberService,
        private AuditService $auditService,
        private FileUploadService $fileUploadService,
    ) {}

    /** Unit assignment aktif user (BR-PHM-02), atau null bila tidak punya. */
    public function defaultRecordingUnitId(User $user): ?int
    {
        return $this->contextSwitchingService->resolveActiveAssignment($user)['assignment']?->organization_unit_id;
    }

    /**
     * Unit pemilik Transaksi Program (BR-PHM-02): unit yang dipilih, atau unit assignment
     * aktif bila tidak dipilih. Keduanya wajib dalam scope user, supaya pencatat tetap bisa
     * melihat transaksinya sendiri (Policy view = canAccessUnit).
     */
    public function resolveRecordingUnit(User $user, mixed $requested, string $pointer = 'data.attributes.organization_unit_id'): int
    {
        $unitId = blank($requested) ? $this->defaultRecordingUnitId($user) : (int) $requested;

        if ($unitId === null) {
            throw ValidationException::withMessages([$pointer => __('errors.donation_transaction.choose_unit')]);
        }

        if (! $this->accessService->canAccessUnit($user, $unitId)) {
            throw ValidationException::withMessages([$pointer => __('errors.donation_transaction.unit_out_of_scope')]);
        }

        return $unitId;
    }

    /**
     * Campaign yang boleh dipilih transaksi milik $unitId (BR-PHM-18): Campaign terbuka dari
     * Program aktif milik unit itu atau unit di atasnya.
     *
     * @return Collection<int, ProgramCampaign>
     */
    public function campaignOptions(int $unitId): Collection
    {
        return $this->openCampaignQuery($unitId)
            ->with(['program:id,name,program_code,donatur_category_id', 'program.donaturCategory:id,name,fund_type,is_active'])
            ->orderBy('name')
            ->get();
    }

    /**
     * Jenis Dana yang bisa dipilih manual (BR-PHM-19): kategori ber-`fund_type` yang aktif.
     * Form menyaring sendiri sesuai cabang (zakat/infaq_restricted vs zakat/infaq_unrestricted).
     *
     * @return Collection<int, DonaturCategory>
     */
    public function fundTypeOptions(): Collection
    {
        return DonaturCategory::query()
            ->whereNotNull('fund_type')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'fund_type']);
    }

    /**
     * Daftar transaksi dalam scope user (BR-PHM-01).
     *
     * @param  array<string, mixed>  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = $this->scopedQuery($user)
            ->with($this->listRelations())
            ->orderByDesc('received_date')
            ->orderByDesc('id');

        $this->applyFilters($query, $filters);

        return $query->paginate($size, ['*'], 'page', $page);
    }

    /** @return Builder<DonationTransaction> */
    public function scopedQuery(User $user): Builder
    {
        return DonationTransaction::query()
            ->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user));
    }

    public function show(DonationTransaction $transaction): DonationTransaction
    {
        return $transaction->load(array_merge($this->listRelations(), [
            'verifiedBy:id,name',
            'cancellations.requestedBy:id,name',
            'cancellations.decidedBy:id,name',
        ]));
    }

    /**
     * Catat Transaksi Program (FR-PHM-06): satu Donatur, satu Jenis Dana, Campaign opsional.
     *
     * @param  array<string, mixed>  $attributes  data.attributes tervalidasi
     */
    public function createProgramTransaction(User $user, array $attributes): DonationTransaction
    {
        $traceId = TraceId::current();

        $unitId = $this->resolveRecordingUnit($user, $attributes['organization_unit_id'] ?? null);
        $donatur = $this->resolveDonatur($user, (int) $attributes['donatur_id']);
        $campaign = $this->resolveCampaign($unitId, $attributes['campaign_id'] ?? null);
        $categoryId = $this->resolveFundType($campaign, $attributes['donatur_category_id'] ?? null);
        [$paymentMethodId, $receivingAccountId] = $this->resolvePayment(
            $unitId,
            (int) $attributes['payment_method_id'],
            $attributes['receiving_account_id'] ?? null,
        );

        $transaction = TransactionRetry::run(function () use ($user, $attributes, $unitId, $donatur, $campaign, $categoryId, $paymentMethodId, $receivingAccountId) {
            $transaction = DonationTransaction::query()->create([
                'transaction_number' => $this->numberService->next(),
                'source' => DonationTransaction::SOURCE_PROGRAM,
                'organization_unit_id' => $unitId,
                'donatur_id' => $donatur->id,
                'donatur_category_id' => $categoryId,
                'campaign_id' => $campaign?->id,
                'payment_method_id' => $paymentMethodId,
                'receiving_account_id' => $receivingAccountId,
                'amount' => $attributes['amount'],
                'received_date' => $attributes['received_date'],
                'recorded_by' => $user->id,
                'is_anonymous' => (bool) ($attributes['is_anonymous'] ?? false),
                'notes' => $attributes['notes'] ?? null,
                'status' => DonationTransaction::STATUS_SUCCESS,
            ]);

            // BR-PHM-30: kategori Program ikut melekat ke Donatur, di transaction yang sama.
            $this->donaturCategoryService->attachFromCampaign($donatur, $campaign, $transaction);

            // BR-PHM-29: Unit Pemilik Log = unit pemilik transaksi.
            $this->auditService->log(
                'donation_transaction.created',
                $transaction,
                null,
                [
                    'transaction_number' => $transaction->transaction_number,
                    'source' => $transaction->source,
                    'donatur_id' => $donatur->id,
                    'donatur_category_id' => $categoryId,
                    'campaign_id' => $campaign?->id,
                    'payment_method_id' => $paymentMethodId,
                    'receiving_account_id' => $receivingAccountId,
                    'amount' => (string) $transaction->amount,
                    'received_date' => $transaction->received_date->toDateString(),
                    'is_anonymous' => $transaction->is_anonymous,
                ],
                null,
                null,
                $unitId,
            );

            return $transaction;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE_PROGRAM => '.$traceId.' => createProgramTransaction : SUCCESS',
            ['trace_id' => $traceId, 'donation_transaction_id' => $transaction->id, 'transaction_number' => $transaction->transaction_number, 'organization_unit_id' => $unitId]
        );

        return $this->show($transaction);
    }

    /**
     * Lampirkan bukti transfer (BR-PHM-22), sekali saja. File disimpan dulu di disk privat,
     * lalu baris transaksi di-lock (skill msd-laravel-row-locking) supaya dua unggahan
     * bersamaan tidak sama-sama lolos cek "belum ada bukti". File yang kalah dihapus lagi.
     */
    public function attachProof(DonationTransaction $transaction, UploadedFile $file): DonationTransaction
    {
        $traceId = TraceId::current();

        $this->ensureProofAttachable($transaction, $traceId);

        $stored = $this->fileUploadService->store($file, 'document', 'donation-transaction-proofs');

        try {
            $transaction = TransactionRetry::run(function () use ($transaction, $stored, $traceId) {
                $locked = DonationTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

                $this->ensureProofAttachable($locked, $traceId);

                $locked->update([
                    'proof_disk' => $stored->disk,
                    'proof_path' => $stored->path,
                    'proof_original_name' => $stored->originalName,
                ]);

                $this->auditService->log(
                    'donation_transaction.proof_attached',
                    $locked,
                    null,
                    ['proof_original_name' => $stored->originalName],
                    null,
                    null,
                    $locked->organization_unit_id,
                );

                return $locked;
            });
        } catch (\Throwable $e) {
            // File baru tidak boleh jadi orphan bila transaksi DB gagal/ditolak (msd-laravel-upload §7).
            $this->fileUploadService->delete($stored->disk, $stored->path);

            throw $e;
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'ATTACH_PROOF => '.$traceId.' => attachProof : SUCCESS',
            ['trace_id' => $traceId, 'donation_transaction_id' => $transaction->id]
        );

        return $this->show($transaction);
    }

    /** 409 bila bukti sudah ada atau transaksi sudah Dibatalkan. */
    private function ensureProofAttachable(DonationTransaction $transaction, string $traceId): void
    {
        $reason = match (true) {
            $transaction->hasProof() => 'proof_already_attached',
            $transaction->status === DonationTransaction::STATUS_CANCELLED => 'proof_on_cancelled',
            default => null,
        };

        if ($reason === null) {
            return;
        }

        Log::channel($this->channelLog)->warning(
            $this->headerLog.'ATTACH_PROOF => '.$traceId.' => attachProof : REJECTED_'.strtoupper($reason),
            ['trace_id' => $traceId, 'donation_transaction_id' => $transaction->id]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', __('errors.donation_transaction.'.$reason)),
        ]], 409));
    }

    /** @return array<int, string|\Closure> */
    private function listRelations(): array
    {
        return [
            'organizationUnit:id,name',
            'donatur:id,donatur_code,name',
            'ziscoContainer:id,type,code',
            'donaturCategory:id,name,fund_type',
            'campaign:id,name,program_id',
            'campaign.program:id,name,program_code',
            'paymentMethod:id,group,name',
            'receivingAccount:id,payment_method_id,account_number,account_name,organization_unit_id',
            'recordedBy:id,name',
        ];
    }

    /** @param  Builder<DonationTransaction>  $query */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (filled($filters['source'] ?? null)) {
            $query->where('source', $filters['source']);
        }

        if (filled($filters['donatur_id'] ?? null)) {
            $query->where('donatur_id', $filters['donatur_id']);
        }

        if (filled($filters['recorded_by'] ?? null)) {
            $query->where('recorded_by', $filters['recorded_by']);
        }

        if (filled($filters['status'] ?? null)) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhereHas('donatur', fn (Builder $d) => $d->where('name', 'like', "%{$search}%"));
            });
        }
    }

    /** @return Builder<ProgramCampaign> */
    private function openCampaignQuery(int $unitId): Builder
    {
        return ProgramCampaign::query()
            ->whereIn('status', self::OPEN_CAMPAIGN_STATUSES)
            ->whereHas('program', fn (Builder $program) => $program
                ->where('status', Program::STATUS_ACTIVE)
                ->whereIn('organization_unit_id', $this->organizationUnitService->ancestorIdsWithSelf($unitId)));
    }

    private function resolveDonatur(User $user, int $donaturId): Donatur
    {
        $donatur = Donatur::query()->find($donaturId);

        if (! $donatur || ! Gate::forUser($user)->allows('view', $donatur)) {
            throw ValidationException::withMessages([
                'data.attributes.donatur_id' => __('errors.donation_transaction.donatur_invalid'),
            ]);
        }

        return $donatur;
    }

    private function resolveCampaign(int $unitId, mixed $campaignId): ?ProgramCampaign
    {
        if (blank($campaignId)) {
            return null;
        }

        $campaign = $this->openCampaignQuery($unitId)->with('program.donaturCategory')->find($campaignId);

        if (! $campaign) {
            throw ValidationException::withMessages([
                'data.attributes.campaign_id' => __('errors.donation_transaction.campaign_invalid'),
            ]);
        }

        return $campaign;
    }

    /**
     * BR-PHM-19: Campaign + Program berkategori → kategori Program (terkunci). Campaign tanpa
     * kategori → Zakat / Infaq Terikat. Tanpa Campaign → Zakat / Infaq Tidak Terikat.
     */
    private function resolveFundType(?ProgramCampaign $campaign, mixed $requestedCategoryId): int
    {
        $pointer = 'data.attributes.donatur_category_id';
        $programCategory = $campaign?->program?->donaturCategory;

        if ($programCategory) {
            if (filled($requestedCategoryId) && (int) $requestedCategoryId !== $programCategory->id) {
                throw ValidationException::withMessages([$pointer => __('errors.donation_transaction.fund_type_locked')]);
            }

            return $programCategory->id;
        }

        $allowed = $campaign
            ? [DonaturCategory::FUND_TYPE_ZAKAT, DonaturCategory::FUND_TYPE_INFAQ_RESTRICTED]
            : [DonaturCategory::FUND_TYPE_ZAKAT, DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED];

        $category = blank($requestedCategoryId) ? null : DonaturCategory::query()
            ->whereKey($requestedCategoryId)
            ->whereIn('fund_type', $allowed)
            ->first();

        if (! $category) {
            throw ValidationException::withMessages([$pointer => __('errors.donation_transaction.fund_type_invalid')]);
        }

        return $category->id;
    }

    /** @return array{0: int, 1: int|null} BR-PHM-04/22 */
    private function resolvePayment(int $unitId, int $paymentMethodId, mixed $receivingAccountId): array
    {
        $method = PaymentMethod::query()->whereKey($paymentMethodId)->where('is_active', true)->first();

        if (! $method) {
            throw ValidationException::withMessages([
                'data.attributes.payment_method_id' => __('errors.donation_transaction.payment_method_invalid'),
            ]);
        }

        if ($method->isCash()) {
            if (filled($receivingAccountId)) {
                throw ValidationException::withMessages([
                    'data.attributes.receiving_account_id' => __('errors.donation_transaction.cash_without_account'),
                ]);
            }

            return [$method->id, null];
        }

        if (blank($receivingAccountId)
            || ! $this->receivingAccountService->isUsableFor((int) $receivingAccountId, $unitId, $method->id)) {
            throw ValidationException::withMessages([
                'data.attributes.receiving_account_id' => __('errors.donation_transaction.receiving_account_invalid'),
            ]);
        }

        return [$method->id, (int) $receivingAccountId];
    }
}
