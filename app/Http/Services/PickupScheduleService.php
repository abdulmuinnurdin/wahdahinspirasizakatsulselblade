<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\Amil\Amil;
use App\Models\AmilAssignment\AmilAssignment;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Notifications\PickupScheduleAssignedNotification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Jadwal Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md §4.4, FR-PHM-05,
 * BR-PHM-07/09/11/12/13, notifikasi FR-PHM-10). Pencatatan hasil (BR-PHM-10/14/15) ada di
 * ticket 10 dan memakai createAutoSchedule() untuk jadwal berikutnya.
 *
 * BR-PHM-12 (satu jadwal `scheduled` per Pundi/Kotak): pembuatan jadwal selalu mengunci baris
 * Pundi/Kotak lebih dulu, dan unique index `open_slot` menjadi pengaman terakhir di database.
 */
class PickupScheduleService
{
    /**
     * @var string
     */
    protected $headerLog = '[PickupScheduleService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public const RELATIONS = [
        'ziscoContainer:id,type,code,status,donatur_id,organization_unit_id,pickup_interval_days',
        'ziscoContainer.donatur:id,donatur_code,name',
        'ziscoContainer.organizationUnit:id,name',
        'amil:id,code,full_name',
    ];

    public const BULK_ASSIGN_MAX = 100;

    public const SKIP_NOT_FOUND = 'not_found';

    public const SKIP_NOT_OPEN = 'not_open';

    public const SKIP_ALREADY_ASSIGNED = 'already_assigned';

    public const SKIP_COLLECTOR_NOT_IN_UNIT = 'collector_not_in_unit';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private OrganizationUnitService $organizationUnitService,
        private AuditService $auditService,
    ) {}

    /**
     * Jadwal milik Pundi/Kotak dalam scope user (BR-PHM-01).
     *
     * @param  array{date_from?: ?string, date_to?: ?string, organization_unit_id?: ?int, type?: ?string, status?: ?string, amil_id?: ?int, unassigned?: bool, zisco_container_id?: ?int, search?: ?string}  $filters
     */
    public function list(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->filteredQuery($user, $filters)
            ->orderBy('scheduled_date')
            ->orderBy('id')
            ->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Scope unit pemilik Pundi/Kotak + filter FR-PHM-05: satu sumber untuk list dan export
     * Excel (msd-laravel-export §3).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<PickupSchedule>
     */
    public function filteredQuery(User $user, array $filters): Builder
    {
        $query = $this->scopedQuery($user)->with(self::RELATIONS);
        $this->applyFilters($query, $filters);

        return $query;
    }

    public function show(PickupSchedule $schedule): PickupSchedule
    {
        return $schedule->loadMissing(self::RELATIONS);
    }

    /**
     * Amil yang sah menjadi Petugas Penjemputan untuk unit pemilik: assignment aktif di unit
     * itu atau unit di bawahnya (closure table, BR-PHM-11/13). Dipakai juga oleh
     * ZiscoContainerService untuk Petugas Langganan dan PickupResultService untuk penjemput.
     *
     * @return Builder<Amil>
     */
    public function eligibleCollectorQuery(int $unitId): Builder
    {
        $unitIds = $this->organizationUnitService->descendantIdsWithSelf($unitId);

        // Qualify nama tabel: assignments() adalah hasManyThrough (organization_members ikut di-join).
        return Amil::query()->whereHas('assignments', fn (Builder $query) => $query
            ->where('amil_assignments.status', AmilAssignment::STATUS_ACTIVE)
            ->whereIn('amil_assignments.organization_unit_id', $unitIds));
    }

    /**
     * Pilihan petugas untuk satu unit, atau untuk sekumpulan jadwal (bagi tugas massal):
     * hanya Amil yang sah di SEMUA unit pemilik jadwal tersebut.
     *
     * @param  array<int, int>  $scheduleIds
     * @return Collection<int, Amil>
     */
    public function collectorOptions(User $user, ?int $unitId, array $scheduleIds): Collection
    {
        if ($unitId !== null) {
            if (! $this->accessService->canAccessUnit($user, $unitId)) {
                throw ValidationException::withMessages([
                    'filter.organization_unit_id' => __('errors.pickup_schedule.unit_out_of_scope'),
                ]);
            }

            $unitIds = [$unitId];
        } else {
            $unitIds = $this->scopedQuery($user)
                ->whereKey($scheduleIds)
                ->join('zisco_containers', 'zisco_containers.id', '=', 'pickup_schedules.zisco_container_id')
                ->distinct()
                ->pluck('zisco_containers.organization_unit_id')
                ->all();
        }

        if ($unitIds === []) {
            return new Collection;
        }

        $query = Amil::query();

        foreach ($unitIds as $id) {
            $query->whereIn('id', $this->eligibleCollectorQuery((int) $id)->select('amils.id'));
        }

        return $query->orderBy('full_name')->get(['id', 'code', 'full_name']);
    }

    /**
     * Pundi/Kotak aktif dalam scope yang belum punya jadwal terbuka, untuk form jadwal manual
     * (BR-PHM-12).
     *
     * @return Collection<int, ZiscoContainer>
     */
    public function containerOptions(User $user, ?string $search, int $limit): Collection
    {
        $query = ZiscoContainer::query()
            ->with(['donatur:id,donatur_code,name', 'organizationUnit:id,name'])
            ->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user))
            ->where('status', ZiscoContainer::STATUS_ACTIVE)
            ->whereDoesntHave('openPickupSchedule');

        if (filled($search)) {
            $query->where(fn (Builder $q) => $q->where('code', 'like', "%{$search}%")
                ->orWhereHas('donatur', fn (Builder $d) => $d->where('name', 'like', "%{$search}%")));
        }

        return $query->orderBy('code')->limit($limit)->get();
    }

    /**
     * Jadwal otomatis pada $fromDate + periode Pundi/Kotak (BR-PHM-09 saat dibuat, BR-PHM-10
     * setelah selesai). WAJIB dipanggil di dalam transaction pemanggil, dengan baris Pundi/Kotak
     * sudah terkunci atau baru dibuat. Tidak membuat apa pun bila Pundi/Kotak tidak aktif atau
     * sudah punya jadwal terbuka (BR-PHM-12).
     *
     * Petugas diisi Petugas Langganan hanya bila masih punya assignment aktif di unit pemilik
     * atau di bawahnya; kalau tidak, dikosongkan menunggu dibagi (BR-PHM-11).
     */
    public function createAutoSchedule(ZiscoContainer $container, CarbonInterface $fromDate, ?int $actorId = null): ?PickupSchedule
    {
        $traceId = TraceId::current();

        if (! $container->isActive() || $container->openPickupSchedule()->exists()) {
            Log::channel($this->channelLog)->info(
                $this->headerLog.'CREATE_AUTO => '.$traceId.' => createAutoSchedule : SKIPPED',
                ['trace_id' => $traceId, 'zisco_container_id' => $container->id, 'status' => $container->status]
            );

            return null;
        }

        $amilId = $container->preferred_amil_id;

        if ($amilId !== null && ! $this->eligibleCollectorQuery($container->organization_unit_id)->whereKey($amilId)->exists()) {
            $amilId = null;
        }

        $schedule = PickupSchedule::query()->create([
            'zisco_container_id' => $container->id,
            'scheduled_date' => $fromDate->copy()->addDays($container->pickup_interval_days)->toDateString(),
            'amil_id' => $amilId,
            'origin' => PickupSchedule::ORIGIN_AUTO,
            'status' => PickupSchedule::STATUS_SCHEDULED,
            'created_by' => $actorId,
        ]);

        $this->auditService->log('pickup_schedule.created', $schedule, null, $this->auditValues($schedule), organizationUnitId: $container->organization_unit_id);
        $this->notifyAssigned($schedule, $container, $actorId);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE_AUTO => '.$traceId.' => createAutoSchedule : SUCCESS',
            ['trace_id' => $traceId, 'pickup_schedule_id' => $schedule->id, 'zisco_container_id' => $container->id, 'amil_id' => $amilId]
        );

        return $schedule;
    }

    /**
     * BR-PHM-07: Pundi/Kotak Ditarik atau Hilang/Rusak menutup jadwal terbuka miliknya menjadi
     * `postponed` dengan alasan sistem. WAJIB dipanggil di dalam transaction perubahan status.
     */
    public function closeOpenSchedules(ZiscoContainer $container, string $containerStatus): void
    {
        $traceId = TraceId::current();
        $reason = PickupSchedule::SYSTEM_REASONS[$containerStatus];

        $schedules = PickupSchedule::query()
            ->where('zisco_container_id', $container->id)
            ->open()
            ->lockForUpdate()
            ->get();

        foreach ($schedules as $schedule) {
            $schedule->update(['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => $reason]);

            $this->auditService->log(
                'pickup_schedule.closed',
                $schedule,
                ['status' => PickupSchedule::STATUS_SCHEDULED],
                ['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => $reason],
                organizationUnitId: $container->organization_unit_id,
            );
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CLOSE_OPEN => '.$traceId.' => closeOpenSchedules : SUCCESS',
            ['trace_id' => $traceId, 'zisco_container_id' => $container->id, 'closed' => $schedules->pluck('id')->all()]
        );
    }

    /**
     * BR-PHM-14 (3): jadwal `manual` baru dari penundaan, dengan petugas yang sama dengan jadwal
     * yang ditunda. WAJIB dipanggil di dalam transaction pemanggil, setelah jadwal lama diubah ke
     * `postponed` (slot jadwal terbuka sudah kosong) dan dengan baris Pundi/Kotak terkunci.
     */
    public function createRescheduled(ZiscoContainer $container, PickupSchedule $postponed, string $date, ?int $actorId): PickupSchedule
    {
        $traceId = TraceId::current();

        $schedule = PickupSchedule::query()->create([
            'zisco_container_id' => $container->id,
            'scheduled_date' => $date,
            'amil_id' => $postponed->amil_id,
            'origin' => PickupSchedule::ORIGIN_MANUAL,
            'status' => PickupSchedule::STATUS_SCHEDULED,
            'created_by' => $actorId,
        ]);

        $this->auditService->log('pickup_schedule.created', $schedule, null, $this->auditValues($schedule), organizationUnitId: $container->organization_unit_id);
        $this->notifyAssigned($schedule, $container, $actorId);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE_RESCHEDULED => '.$traceId.' => createRescheduled : SUCCESS',
            ['trace_id' => $traceId, 'pickup_schedule_id' => $schedule->id, 'postponed_schedule_id' => $postponed->id, 'zisco_container_id' => $container->id]
        );

        return $schedule;
    }

    /**
     * Jadwal manual (BR-PHM-12): hanya untuk Pundi/Kotak aktif yang belum punya jadwal terbuka.
     *
     * @param  array{zisco_container_id: int, scheduled_date: string, amil_id?: ?int}  $attributes
     */
    public function createManual(User $user, array $attributes): PickupSchedule
    {
        $traceId = TraceId::current();

        $container = ZiscoContainer::query()->find($attributes['zisco_container_id']);

        if ($container === null || ! $this->accessService->canAccessUnit($user, $container->organization_unit_id)) {
            throw ValidationException::withMessages([
                'data.attributes.zisco_container_id' => __('errors.pickup_schedule.container_out_of_scope'),
            ]);
        }

        $amilId = $attributes['amil_id'] ?? null;
        $this->assertCollectorAllowed($amilId, $container->organization_unit_id);

        $schedule = TransactionRetry::run(function () use ($user, $container, $attributes, $amilId) {
            $locked = ZiscoContainer::query()->lockForUpdate()->findOrFail($container->id);

            if (! $locked->isActive()) {
                $this->conflict('CREATE_MANUAL', 'createManual', __('errors.pickup_schedule.container_not_active'), ['zisco_container_id' => $locked->id]);
            }

            if ($locked->openPickupSchedule()->exists()) {
                $this->conflict('CREATE_MANUAL', 'createManual', __('errors.pickup_schedule.open_schedule_exists'), ['zisco_container_id' => $locked->id]);
            }

            $schedule = PickupSchedule::query()->create([
                'zisco_container_id' => $locked->id,
                'scheduled_date' => $attributes['scheduled_date'],
                'amil_id' => $amilId,
                'origin' => PickupSchedule::ORIGIN_MANUAL,
                'status' => PickupSchedule::STATUS_SCHEDULED,
                'created_by' => $user->id,
            ]);

            $this->auditService->log('pickup_schedule.created', $schedule, null, $this->auditValues($schedule), organizationUnitId: $locked->organization_unit_id);
            $this->notifyAssigned($schedule, $locked, $user->id);

            return $schedule;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE_MANUAL => '.$traceId.' => createManual : SUCCESS',
            ['trace_id' => $traceId, 'pickup_schedule_id' => $schedule->id, 'zisco_container_id' => $container->id]
        );

        return $this->show($schedule);
    }

    /** Ubah tanggal jadwal yang masih terbuka (BR-PHM-12). */
    public function reschedule(PickupSchedule $schedule, string $date): PickupSchedule
    {
        $traceId = TraceId::current();

        $schedule = TransactionRetry::run(function () use ($schedule, $date) {
            $locked = PickupSchedule::query()->with('ziscoContainer')->lockForUpdate()->findOrFail($schedule->id);

            if (! $locked->isScheduled()) {
                $this->conflict('RESCHEDULE', 'reschedule', __('errors.pickup_schedule.not_open'), ['pickup_schedule_id' => $locked->id]);
            }

            $old = $locked->scheduled_date->toDateString();

            if ($old !== $date) {
                $locked->update(['scheduled_date' => $date]);

                $this->auditService->log(
                    'pickup_schedule.rescheduled',
                    $locked,
                    ['scheduled_date' => $old],
                    ['scheduled_date' => $date],
                    organizationUnitId: $locked->ziscoContainer->organization_unit_id,
                );
            }

            return $locked;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'RESCHEDULE => '.$traceId.' => reschedule : SUCCESS',
            ['trace_id' => $traceId, 'pickup_schedule_id' => $schedule->id, 'scheduled_date' => $date]
        );

        return $this->show($schedule);
    }

    /** Tetapkan atau ganti petugas satu jadwal terbuka (BR-PHM-13). */
    public function assign(User $user, PickupSchedule $schedule, int $amilId): PickupSchedule
    {
        $traceId = TraceId::current();

        $this->assertCollectorAllowed($amilId, $schedule->ziscoContainer->organization_unit_id);

        $schedule = TransactionRetry::run(function () use ($user, $schedule, $amilId) {
            $locked = PickupSchedule::query()->with('ziscoContainer')->lockForUpdate()->findOrFail($schedule->id);

            if (! $locked->isScheduled()) {
                $this->conflict('ASSIGN', 'assign', __('errors.pickup_schedule.not_open'), ['pickup_schedule_id' => $locked->id]);
            }

            $this->applyAssignment($user, $locked, $amilId);

            return $locked;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'ASSIGN => '.$traceId.' => assign : SUCCESS',
            ['trace_id' => $traceId, 'pickup_schedule_id' => $schedule->id, 'amil_id' => $amilId]
        );

        return $this->show($schedule);
    }

    /**
     * Bagi tugas massal (FR-PHM-05): satu Amil untuk beberapa jadwal yang belum punya petugas.
     * Partial success: jadwal yang tidak sah dilewati beserta alasannya, sisanya tetap diproses.
     * Tiap jadwal di transaction sendiri dengan lock baris, supaya satu kegagalan tidak
     * membatalkan yang lain.
     *
     * @param  array<int, int>  $scheduleIds
     * @return array{assigned: array<int, int>, skipped: array<int, array{id: int, reason: string}>}
     */
    public function bulkAssign(User $user, array $scheduleIds, int $amilId): array
    {
        $traceId = TraceId::current();
        $scheduleIds = array_values(array_unique(array_map('intval', $scheduleIds)));

        $visible = $this->scopedQuery($user)->whereKey($scheduleIds)->with('ziscoContainer')->get()->keyBy('id');
        $eligibleUnits = [];
        $assigned = [];
        $skipped = [];

        foreach ($scheduleIds as $id) {
            $schedule = $visible->get($id);

            if ($schedule === null) {
                $skipped[] = ['id' => $id, 'reason' => self::SKIP_NOT_FOUND];

                continue;
            }

            $unitId = $schedule->ziscoContainer->organization_unit_id;
            $eligibleUnits[$unitId] ??= $this->eligibleCollectorQuery($unitId)->whereKey($amilId)->exists();

            if (! $eligibleUnits[$unitId]) {
                $skipped[] = ['id' => $id, 'reason' => self::SKIP_COLLECTOR_NOT_IN_UNIT];

                continue;
            }

            $reason = TransactionRetry::run(function () use ($user, $id, $amilId) {
                $locked = PickupSchedule::query()->with('ziscoContainer')->lockForUpdate()->findOrFail($id);

                if (! $locked->isScheduled()) {
                    return self::SKIP_NOT_OPEN;
                }

                if ($locked->amil_id !== null) {
                    return self::SKIP_ALREADY_ASSIGNED;
                }

                $this->applyAssignment($user, $locked, $amilId);

                return null;
            });

            if ($reason === null) {
                $assigned[] = $id;
            } else {
                $skipped[] = ['id' => $id, 'reason' => $reason];
            }
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'BULK_ASSIGN => '.$traceId.' => bulkAssign : SUCCESS',
            ['trace_id' => $traceId, 'amil_id' => $amilId, 'assigned' => $assigned, 'skipped' => $skipped]
        );

        return ['assigned' => $assigned, 'skipped' => $skipped];
    }

    /** @return Builder<PickupSchedule> */
    private function scopedQuery(User $user): Builder
    {
        return PickupSchedule::query()->whereIn(
            'pickup_schedules.zisco_container_id',
            ZiscoContainer::query()->select('id')->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user)),
        );
    }

    /** Dipanggil di dalam transaction dengan baris jadwal terkunci. */
    private function applyAssignment(User $user, PickupSchedule $schedule, int $amilId): void
    {
        if ($schedule->amil_id === $amilId) {
            return;
        }

        $old = ['amil_id' => $schedule->amil_id];
        $schedule->update(['amil_id' => $amilId]);

        $this->auditService->log(
            'pickup_schedule.assigned',
            $schedule,
            $old,
            ['amil_id' => $amilId],
            organizationUnitId: $schedule->ziscoContainer->organization_unit_id,
        );

        $this->notifyAssigned($schedule, $schedule->ziscoContainer, $user->id);
    }

    /**
     * FR-PHM-10: Notifikasi ke user milik Amil petugas. Di-dispatch setelah commit
     * (InAppNotification::afterCommit), jadi aman dipanggil di dalam transaction.
     */
    private function notifyAssigned(PickupSchedule $schedule, ZiscoContainer $container, ?int $actorId): void
    {
        if ($schedule->amil_id === null) {
            return;
        }

        $amil = Amil::query()->with('user')->find($schedule->amil_id);

        $amil?->user?->notify(new PickupScheduleAssignedNotification($schedule, $container->code, $container->type, $actorId));
    }

    /** Petugas yang dipilih harus memenuhi syarat untuk unit pemilik Pundi/Kotak. Boleh kosong. */
    private function assertCollectorAllowed(mixed $amilId, int $unitId): void
    {
        if (blank($amilId)) {
            return;
        }

        if (! $this->eligibleCollectorQuery($unitId)->whereKey((int) $amilId)->exists()) {
            throw ValidationException::withMessages([
                'data.attributes.amil_id' => __('errors.pickup_schedule.collector_not_in_unit'),
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function auditValues(PickupSchedule $schedule): array
    {
        return [
            'zisco_container_id' => $schedule->zisco_container_id,
            'scheduled_date' => $schedule->scheduled_date->toDateString(),
            'amil_id' => $schedule->amil_id,
            'origin' => $schedule->origin,
            'status' => $schedule->status,
        ];
    }

    /** Mencatat log lalu menghentikan request dengan 409. */
    private function conflict(string $action, string $function, string $detail, array $context): never
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.$action.' => '.$traceId.' => '.$function.' : REJECTED_CONFLICT',
            ['trace_id' => $traceId, ...$context]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', $detail),
        ]], 409));
    }

    /**
     * Filter list jadwal FR-PHM-05. Publik supaya "Jadwal saya" Android
     * (MobilePickupScheduleService, FR-PHM-11) memakai definisi filter yang sama.
     *
     * @param  Builder<PickupSchedule>  $query
     */
    public function applyFilters(Builder $query, array $filters): void
    {
        if (filled($filters['date_from'] ?? null)) {
            $query->whereDate('scheduled_date', '>=', $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $query->whereDate('scheduled_date', '<=', $filters['date_to']);
        }

        foreach (['amil_id', 'zisco_container_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        if (! empty($filters['unassigned'])) {
            $query->whereNull('amil_id');
        }

        $containerFilters = array_filter([
            'organization_unit_id' => $filters['organization_unit_id'] ?? null,
            'type' => $filters['type'] ?? null,
        ], 'filled');

        if ($containerFilters !== []) {
            $query->whereHas('ziscoContainer', fn (Builder $q) => $q->where($containerFilters));
        }

        $today = today()->toDateString();

        match ($filters['status'] ?? null) {
            PickupSchedule::STATUS_SCHEDULED => $query->open()->whereDate('scheduled_date', '>=', $today),
            PickupSchedule::DISPLAY_OVERDUE => $query->open()->whereDate('scheduled_date', '<', $today),
            PickupSchedule::STATUS_COMPLETED, PickupSchedule::STATUS_POSTPONED => $query->where('status', $filters['status']),
            default => null,
        };

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];

            $query->whereHas('ziscoContainer', fn (Builder $q) => $q->where('code', 'like', "%{$search}%")
                ->orWhereHas('donatur', fn (Builder $d) => $d->where('name', 'like', "%{$search}%")));
        }
    }
}
