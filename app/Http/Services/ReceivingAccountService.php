<?php

namespace App\Http\Services;

use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Master Rekening Penerimaan (.prd/feature/22-penghimpunan-transaksi.md FR-PHM-02, BR-PHM-01/03/04). */
class ReceivingAccountService
{
    /**
     * @var string
     */
    protected $headerLog = '[ReceivingAccountService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private OrganizationUnitService $organizationUnitService,
    ) {}

    /**
     * Rekening milik unit dalam scope user (BR-PHM-01).
     *
     * @param  array{payment_method_id?: int|null, organization_unit_id?: int|null, is_active?: bool|null, search?: string|null}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        $query = ReceivingAccount::query()
            ->with(['paymentMethod', 'organizationUnit:id,name'])
            ->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user));

        $this->applyFilters($query, $filters);

        return $query->orderBy('organization_unit_id')->orderBy('account_name')
            ->paginate($size, ['*'], 'page', $page);
    }

    /**
     * BR-PHM-04: rekening AKTIF yang boleh dipilih transaksi milik $unitId — milik unit itu
     * atau unit di atasnya. Tidak dibatasi scope user (Gerai boleh memakai rekening Pusat),
     * tapi $unitId sendiri wajib dalam scope user.
     *
     * @return Collection<int, ReceivingAccount>
     */
    public function usableFor(User $user, int $unitId, ?int $paymentMethodId = null): Collection
    {
        if (! $this->accessService->canAccessUnit($user, $unitId)) {
            throw ValidationException::withMessages([
                'filter.usable_for_unit' => __('errors.receiving_account.unit_out_of_scope'),
            ]);
        }

        return ReceivingAccount::query()
            ->with(['paymentMethod', 'organizationUnit:id,name'])
            ->where('is_active', true)
            ->whereIn('organization_unit_id', $this->organizationUnitService->ancestorIdsWithSelf($unitId))
            ->when($paymentMethodId, fn ($query) => $query->where('payment_method_id', $paymentMethodId))
            ->orderBy('account_name')
            ->get();
    }

    /** Dipakai validasi transaksi (BR-PHM-04/22). */
    public function isUsableFor(int $accountId, int $unitId, int $paymentMethodId): bool
    {
        return ReceivingAccount::query()
            ->whereKey($accountId)
            ->where('is_active', true)
            ->where('payment_method_id', $paymentMethodId)
            ->whereIn('organization_unit_id', $this->organizationUnitService->ancestorIdsWithSelf($unitId))
            ->exists();
    }

    public function show(ReceivingAccount $account): ReceivingAccount
    {
        return $account->loadMissing(['paymentMethod', 'organizationUnit:id,name']);
    }

    public function create(User $user, array $attributes): ReceivingAccount
    {
        $traceId = TraceId::current();

        if (! $this->accessService->canAccessUnit($user, (int) $attributes['organization_unit_id'])) {
            throw ValidationException::withMessages([
                'data.attributes.organization_unit_id' => __('errors.receiving_account.unit_out_of_scope'),
            ]);
        }

        $paymentMethod = PaymentMethod::query()->find($attributes['payment_method_id']);

        if (! $paymentMethod || $paymentMethod->isCash() || ! $paymentMethod->is_active) {
            throw ValidationException::withMessages([
                'data.attributes.payment_method_id' => __('errors.receiving_account.payment_method_invalid'),
            ]);
        }

        $account = ReceivingAccount::query()->create($attributes + ['is_active' => true]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'receiving_account_id' => $account->id, 'organization_unit_id' => $account->organization_unit_id]
        );

        return $this->show($account);
    }

    public function update(ReceivingAccount $account, array $attributes): ReceivingAccount
    {
        $traceId = TraceId::current();

        $account->update($attributes);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'receiving_account_id' => $account->id]
        );

        return $this->show($account);
    }

    public function setActive(ReceivingAccount $account, bool $isActive): ReceivingAccount
    {
        $traceId = TraceId::current();

        $account->update(['is_active' => $isActive]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.($isActive ? 'ACTIVATE' : 'DEACTIVATE').' => '.$traceId.' => setActive : SUCCESS',
            ['trace_id' => $traceId, 'receiving_account_id' => $account->id, 'is_active' => $isActive]
        );

        return $this->show($account);
    }

    /** @param  Builder<ReceivingAccount>  $query */
    private function applyFilters($query, array $filters): void
    {
        if (filled($filters['payment_method_id'] ?? null)) {
            $query->where('payment_method_id', $filters['payment_method_id']);
        }

        if (filled($filters['organization_unit_id'] ?? null)) {
            $query->where('organization_unit_id', $filters['organization_unit_id']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(fn ($q) => $q->where('account_number', 'like', "%{$search}%")->orWhere('account_name', 'like', "%{$search}%"));
        }
    }
}
