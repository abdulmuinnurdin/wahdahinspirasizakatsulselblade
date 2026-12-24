<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\Amil\Amil;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\Donatur\Donatur;
use App\Models\DonaturType\DonaturType;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pundi Sedekah & Kotak Amal (docs/prd/feature/22-penghimpunan-transaksi.md §4.3, FR-PHM-03/04,
 * BR-PHM-01/05–08). Semua mutasi di dalam TransactionRetry + audit di transaction yang sama
 * (BR-PHM-29). Jadwal Penjemputan otomatis pertama dibuat saat Pundi/Kotak dibuat (BR-PHM-09),
 * dan jadwal terbuka ditutup saat Ditarik/Hilang-Rusak (BR-PHM-07) — lewat PickupScheduleService.
 */
class ZiscoContainerService
{
    /**
     * @var string
     */
    protected $headerLog = '[ZiscoContainerService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    private const RELATIONS = ['donatur:id,donatur_code,name,donatur_type_id,outlet_id', 'organizationUnit:id,name', 'preferredAmil:id,code,full_name', 'openPickupSchedule:id,zisco_container_id,scheduled_date,status'];

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private OrganizationUnitService $organizationUnitService,
        private ContextSwitchingService $contextSwitchingService,
        private AuditService $auditService,
        private PickupScheduleService $pickupScheduleService,
    ) {}

    /**
     * Pundi/Kotak milik unit dalam scope user (BR-PHM-01).
     *
     * @param  array{type?: ?string, status?: ?string, donatur_id?: ?int, organization_unit_id?: ?int, preferred_amil_id?: ?int, search?: ?string}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->filteredQuery($user, $filters)->latest('id')->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Scope unit + filter list Pundi/Kotak beserta Total Terhimpun: satu sumber untuk list dan
     * export Excel (msd-laravel-export §3).
     *
     * @param  array{type?: ?string, status?: ?string, donatur_id?: ?int, organization_unit_id?: ?int, preferred_amil_id?: ?int, search?: ?string}  $filters
     * @return Builder<ZiscoContainer>
     */
    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = ZiscoContainer::query()
            ->with(self::RELATIONS)
            ->withSum($this->totalCollected(), 'amount')
            ->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user));

        $this->applyFilters($query, $filters);

        return $query;
    }

    public function show(ZiscoContainer $container): ZiscoContainer
    {
        return $container->loadMissing(self::RELATIONS)->loadSum($this->totalCollected(), 'amount');
    }

    /**
     * Riwayat jadwal satu Pundi/Kotak, semua status, terbaru dulu (FR-PHM-03/04 Detail/History).
     * Setiap jadwal membawa jumlah transaksinya dan yang masih dihitung Berhasil, untuk
     * menentukan apakah "Catat koreksi" bisa dipakai (BR-PHM-28).
     */
    public function pickupSchedules(ZiscoContainer $container, int $size, int $page): LengthAwarePaginator
    {
        return PickupSchedule::query()
            ->where('zisco_container_id', $container->id)
            ->with(['amil:id,code,full_name', 'collectedByAmil:id,code,full_name'])
            ->withCount([
                'donationTransactions as transaction_count',
                'donationTransactions as counted_transaction_count' => fn (Builder $q) => $q->whereIn('status', DonationTransaction::COUNTED_STATUSES),
            ])
            ->orderByDesc('scheduled_date')
            ->orderByDesc('id')
            ->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Total terhimpun = jumlah Transaksi Zisco yang dihitung Berhasil (`success` +
     * `cancel_requested`, BR-PHM-31), termasuk transaksi koreksi; yang Dibatalkan tidak.
     *
     * @return array<string, \Closure>
     */
    private function totalCollected(): array
    {
        return ['donationTransactions as total_collected' => fn (Builder $q) => $q->whereIn('status', DonationTransaction::COUNTED_STATUSES)];
    }

    /**
     * Petugas Langganan yang sah untuk unit pemilik: Amil dengan assignment aktif di unit itu
     * atau unit di bawahnya (closure table, BR-PHM-11/13). $unitId wajib dalam scope user.
     *
     * @return Collection<int, Amil>
     */
    public function collectorOptions(User $user, int $unitId): Collection
    {
        if (! $this->accessService->canAccessUnit($user, $unitId)) {
            throw ValidationException::withMessages([
                'filter.organization_unit_id' => __('errors.zisco_container.unit_out_of_scope'),
            ]);
        }

        return $this->collectorQuery($unitId)->orderBy('full_name')->get(['id', 'code', 'full_name']);
    }

    /**
     * Mendaftarkan Pundi/Kotak dengan kode otomatis, sekaligus membuat jadwal penjemputan
     * pertamanya.
     */
    public function create(User $user, array $attributes): ZiscoContainer
    {
        $traceId = TraceId::current();

        $type = $attributes['type'];
        $unitId = $this->resolveOwnerUnitId($user, $attributes['organization_unit_id'] ?? null);
        $donatur = Donatur::query()->with('donaturType')->find($attributes['donatur_id']);

        $this->assertDonaturAllowed($user, $donatur, $type);

        $preferredAmilId = $attributes['preferred_amil_id'] ?? null;
        $this->assertCollectorAllowed($preferredAmilId, $unitId);

        $container = TransactionRetry::run(function () use ($user, $attributes, $type, $unitId, $preferredAmilId) {
            $container = ZiscoContainer::query()->create([
                'type' => $type,
                'code' => $this->nextCode($type),
                'donatur_id' => $attributes['donatur_id'],
                'organization_unit_id' => $unitId,
                'status' => ZiscoContainer::STATUS_ACTIVE,
                'pickup_interval_days' => $attributes['pickup_interval_days'] ?? ZiscoContainer::DEFAULT_PICKUP_INTERVAL_DAYS,
                'preferred_amil_id' => $preferredAmilId,
                'placed_at' => $attributes['placed_at'],
                'location_note' => $attributes['location_note'] ?? null,
                'created_by' => $user->id,
            ]);

            $this->auditService->log('zisco_container.created', $container, null, $container->getAttributes(), organizationUnitId: $unitId);

            // BR-PHM-09: jadwal otomatis pertama = tanggal ditempatkan + periode.
            $this->pickupScheduleService->createAutoSchedule($container, $container->placed_at, $user->id);

            return $container;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            ['trace_id' => $traceId, 'zisco_container_id' => $container->id, 'code' => $container->code, 'organization_unit_id' => $unitId]
        );

        return $this->show($container);
    }

    /**
     * Hanya pickup_interval_days, preferred_amil_id, location_note (FR-PHM-03) — field lain
     * ditolak FormRequest. Mengubah periode tidak menggeser jadwal yang sudah terbuka.
     */
    public function update(ZiscoContainer $container, array $attributes): ZiscoContainer
    {
        $traceId = TraceId::current();

        if (! $container->isActive()) {
            $this->rejectNotActive($container, 'UPDATE', 'update');
        }

        if (array_key_exists('preferred_amil_id', $attributes)) {
            $this->assertCollectorAllowed($attributes['preferred_amil_id'], $container->organization_unit_id);
        }

        $container = TransactionRetry::run(function () use ($container, $attributes) {
            $before = $container->getAttributes();

            $container->update($attributes);
            $changes = $container->getChanges();
            unset($changes['updated_at']);

            if (! empty($changes)) {
                $this->auditService->log(
                    'zisco_container.updated',
                    $container,
                    array_intersect_key($before, $changes),
                    $changes,
                    organizationUnitId: $container->organization_unit_id,
                );
            }

            return $container;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'UPDATE => '.$traceId.' => update : SUCCESS',
            ['trace_id' => $traceId, 'zisco_container_id' => $container->id]
        );

        return $this->show($container);
    }

    /**
     * BR-PHM-07: Ditarik / Hilang-Rusak wajib catatan dan tidak bisa kembali ke Aktif. Baris
     * dikunci supaya dua perubahan status bersamaan tidak saling menimpa.
     */
    public function changeStatus(ZiscoContainer $container, string $status, string $note): ZiscoContainer
    {
        $traceId = TraceId::current();

        $container = TransactionRetry::run(function () use ($container, $status, $note) {
            $locked = ZiscoContainer::query()->lockForUpdate()->findOrFail($container->id);

            if (! $locked->isActive()) {
                $this->rejectNotActive($locked, 'CHANGE_STATUS', 'changeStatus');
            }

            $old = ['status' => $locked->status];

            $locked->update([
                'status' => $status,
                'status_changed_at' => now(),
                'status_note' => $note,
            ]);

            $this->auditService->log(
                'zisco_container.status_changed',
                $locked,
                $old,
                ['status' => $status],
                $note,
                organizationUnitId: $locked->organization_unit_id,
            );

            // BR-PHM-07: jadwal terbuka ikut ditutup (postponed, alasan sistem).
            $this->pickupScheduleService->closeOpenSchedules($locked, $status);

            return $locked;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CHANGE_STATUS => '.$traceId.' => changeStatus : SUCCESS',
            ['trace_id' => $traceId, 'zisco_container_id' => $container->id, 'status' => $status]
        );

        return $this->show($container);
    }

    /**
     * Unit pemilik: unit yang dipilih (wajib dalam scope), atau unit assignment aktif
     * pencatat (BR-PHM-02). Tanpa keduanya → wajib memilih unit.
     */
    private function resolveOwnerUnitId(User $user, mixed $requestedUnitId): int
    {
        if (filled($requestedUnitId)) {
            if (! $this->accessService->canAccessUnit($user, (int) $requestedUnitId)) {
                throw ValidationException::withMessages([
                    'data.attributes.organization_unit_id' => __('errors.zisco_container.unit_out_of_scope'),
                ]);
            }

            return (int) $requestedUnitId;
        }

        $assignment = $this->contextSwitchingService->resolveActiveAssignment($user)['assignment'];

        if ($assignment === null) {
            throw ValidationException::withMessages([
                'data.attributes.organization_unit_id' => __('errors.zisco_container.unit_required'),
            ]);
        }

        return (int) $assignment->organization_unit_id;
    }

    /** BR-PHM-05: Donatur dalam scope user; Kotak Amal hanya ke jenis bukan Individu. */
    private function assertDonaturAllowed(User $user, ?Donatur $donatur, string $type): void
    {
        if ($donatur === null || ! Gate::forUser($user)->allows('view', $donatur)) {
            throw ValidationException::withMessages([
                'data.attributes.donatur_id' => __('errors.zisco_container.donatur_out_of_scope'),
            ]);
        }

        if ($type === ZiscoContainer::TYPE_KOTAK_AMAL && $donatur->donaturType?->name === DonaturType::NAME_INDIVIDUAL) {
            throw ValidationException::withMessages([
                'data.attributes.donatur_id' => __('errors.zisco_container.kotak_amal_individual'),
            ]);
        }
    }

    /** Petugas Langganan yang dipilih harus memenuhi syarat untuk unit pemilik. Boleh kosong. */
    private function assertCollectorAllowed(mixed $amilId, int $unitId): void
    {
        if (blank($amilId)) {
            return;
        }

        if (! $this->collectorQuery($unitId)->whereKey((int) $amilId)->exists()) {
            throw ValidationException::withMessages([
                'data.attributes.preferred_amil_id' => __('errors.zisco_container.collector_not_in_unit'),
            ]);
        }
    }

    /** @return Builder<Amil> */
    private function collectorQuery(int $unitId): Builder
    {
        return $this->pickupScheduleService->eligibleCollectorQuery($unitId);
    }

    /**
     * Kode berurutan per type (PS-000001 / KA-000001). Dipanggil di dalam transaction:
     * baris counter dibuat bila belum ada (insertOrIgnore), lalu dikunci lockForUpdate()
     * sehingga dua pencatatan bersamaan tidak mendapat nomor yang sama.
     */
    private function nextCode(string $type): string
    {
        $now = now();

        DB::table('zisco_container_counters')->insertOrIgnore([
            'type' => $type, 'last_number' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $counter = DB::table('zisco_container_counters')->where('type', $type)->lockForUpdate()->first();
        $next = (int) $counter->last_number + 1;

        DB::table('zisco_container_counters')->where('type', $type)->update(['last_number' => $next, 'updated_at' => $now]);

        return ZiscoContainer::CODE_PREFIXES[$type].'-'.Str::padLeft((string) $next, 6, '0');
    }

    /** Mencatat log lalu menghentikan request dengan 409 karena Pundi/Kotak sudah tidak aktif. */
    private function rejectNotActive(ZiscoContainer $container, string $action, string $function): never
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.$action.' => '.$traceId.' => '.$function.' : REJECTED_NOT_ACTIVE',
            ['trace_id' => $traceId, 'zisco_container_id' => $container->id, 'status' => $container->status]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', __('errors.zisco_container.not_active')),
        ]], 409));
    }

    /**
     * Menerapkan filter list. Pencarian mencakup kode dan nama Donatur.
     *
     * @param  Builder<ZiscoContainer>  $query
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        foreach (['type', 'status', 'donatur_id', 'organization_unit_id', 'preferred_amil_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];

            $query->where(fn (Builder $q) => $q->where('code', 'like', "%{$search}%")
                ->orWhereHas('donatur', fn (Builder $d) => $d->where('name', 'like', "%{$search}%")));
        }
    }
}
