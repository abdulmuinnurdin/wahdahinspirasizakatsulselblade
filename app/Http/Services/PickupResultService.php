<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Catat hasil Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-05, BR-PHM-10/14/15/16):
 * (1) nominal > 0 → jadwal `completed` + satu Transaksi Zisco, (2) Rp0 → `completed` tanpa
 * transaksi, (3) gagal dijemput → `postponed` + jadwal `manual` baru dengan petugas yang sama.
 * Jadwal otomatis berikutnya untuk (1)/(2) = tanggal penjemputan + periode (BR-PHM-10).
 *
 * BR-PHM-15: semua dalam satu transaction; baris Pundi/Kotak lalu baris jadwal dikunci (urutan
 * sama dengan pembuatan jadwal dan perubahan status Pundi/Kotak, supaya tidak deadlock), dan
 * jadwal yang sudah tidak `scheduled` ditolak 409. Retry dengan Idempotency-Key yang sama
 * dijawab middleware `idempotent`.
 */
class PickupResultService
{
    /**
     * @var string
     */
    protected $headerLog = '[PickupResultService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public const OUTCOME_COMPLETED = 'completed';

    public const OUTCOME_POSTPONED = 'postponed';

    public const OUTCOMES = [self::OUTCOME_COMPLETED, self::OUTCOME_POSTPONED];

    public function __construct(
        private PickupScheduleService $scheduleService,
        private ZiscoTransactionService $ziscoTransactionService,
        private AuditService $auditService,
    ) {}

    /**
     * Dicatat sendiri oleh petugas jadwal (`pickup-schedule.record`), atau oleh admin atas nama
     * petugas (`pickup-schedule.record-on-behalf`, BR-PHM-14). Policy sudah memastikan salah
     * satunya; di sini ditentukan modenya dan siapa yang benar-benar menjemput.
     *
     * @param  array{outcome: string, collected_amount?: mixed, collected_date?: ?string, collected_by_amil_id?: mixed, notes?: ?string, postponed_reason?: ?string, rescheduled_date?: ?string}  $attributes
     * @return array{schedule: PickupSchedule, transaction: ?DonationTransaction, next_schedule: ?PickupSchedule}
     */
    public function record(User $user, PickupSchedule $schedule, array $attributes): array
    {
        $traceId = TraceId::current();

        $ownAmilId = $this->ownCollectorAmilId($user, $schedule);
        $requestedCollectorId = blank($attributes['collected_by_amil_id'] ?? null) ? null : (int) $attributes['collected_by_amil_id'];

        if ($ownAmilId !== null && $requestedCollectorId !== null && $requestedCollectorId !== $ownAmilId) {
            throw ValidationException::withMessages([
                'data.attributes.collected_by_amil_id' => __('errors.pickup_result.collector_self_only'),
            ]);
        }

        $result = TransactionRetry::run(function () use ($user, $schedule, $attributes, $ownAmilId, $requestedCollectorId) {
            $container = ZiscoContainer::query()->lockForUpdate()->findOrFail($schedule->zisco_container_id);
            $locked = PickupSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if (! $locked->isScheduled()) {
                $this->conflict('RECORD', __('errors.pickup_result.already_recorded'), ['pickup_schedule_id' => $locked->id, 'status' => $locked->status]);
            }

            // Petugas bisa diganti di antara cek Policy dan lock: mode "sendiri" dicek ulang.
            if ($ownAmilId !== null && $locked->amil_id !== $ownAmilId) {
                $this->conflict('RECORD', __('errors.pickup_result.collector_changed'), ['pickup_schedule_id' => $locked->id]);
            }

            return $attributes['outcome'] === self::OUTCOME_POSTPONED
                ? $this->postpone($user, $container, $locked, $attributes)
                : $this->complete($user, $container, $locked, $attributes, $ownAmilId ?? $requestedCollectorId ?? $locked->amil_id);
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'RECORD => '.$traceId.' => record : SUCCESS',
            [
                'trace_id' => $traceId,
                'pickup_schedule_id' => $schedule->id,
                'outcome' => $attributes['outcome'],
                'on_behalf' => $ownAmilId === null,
                'donation_transaction_id' => $result['transaction']?->id,
                'next_pickup_schedule_id' => $result['next_schedule']?->id,
            ]
        );

        return $result;
    }

    /**
     * Mode "sendiri" (PickupSchedulePolicy::recordsOwn): user punya `pickup-schedule.record` dan
     * Amil miliknya adalah petugas jadwal. Selain itu dianggap atas nama petugas.
     */
    private function ownCollectorAmilId(User $user, PickupSchedule $schedule): ?int
    {
        return Gate::forUser($user)->allows('recordsOwn', $schedule) ? $user->amil?->id : null;
    }

    /**
     * Menutup jadwal sebagai selesai: mencatat transaksi (hanya kalau nominal di atas 0) dan
     * membuat jadwal otomatis berikutnya.
     *
     * @return array{schedule: PickupSchedule, transaction: ?DonationTransaction, next_schedule: ?PickupSchedule}
     */
    private function complete(User $user, ZiscoContainer $container, PickupSchedule $schedule, array $attributes, ?int $collectorId): array
    {
        if ($collectorId === null) {
            throw ValidationException::withMessages([
                'data.attributes.collected_by_amil_id' => __('errors.pickup_result.collector_required'),
            ]);
        }

        if (! $this->scheduleService->eligibleCollectorQuery($container->organization_unit_id)->whereKey($collectorId)->exists()) {
            throw ValidationException::withMessages([
                'data.attributes.collected_by_amil_id' => __('errors.pickup_result.collector_not_in_unit'),
            ]);
        }

        $timezone = config('api-format.timezone');
        $collectedDate = filled($attributes['collected_date'] ?? null)
            ? $attributes['collected_date']
            : now($timezone)->toDateString();
        $amount = number_format((float) $attributes['collected_amount'], 2, '.', '');

        // BR-PHM-14 (1): hanya nominal > 0 yang menjadi transaksi; Rp0 cukup menutup jadwal.
        $transaction = (float) $amount > 0
            ? $this->ziscoTransactionService->create($container, $schedule, $user, $amount, $collectedDate, $attributes['notes'] ?? null)
            : null;

        $old = ['status' => $schedule->status];

        $schedule->update([
            'status' => PickupSchedule::STATUS_COMPLETED,
            // Tanggal = tanggal penjemputan, jam = waktu pencatatan (zona waktu operasional).
            'completed_at' => Carbon::parse($collectedDate.' '.now($timezone)->format('H:i:s'), $timezone)
                ->setTimezone(config('app.timezone')),
            'collected_amount' => $amount,
            'collected_by_amil_id' => $collectorId,
            'donation_transaction_id' => $transaction?->id,
        ]);

        $this->auditService->log(
            'pickup_schedule.completed',
            $schedule,
            $old,
            [
                'status' => PickupSchedule::STATUS_COMPLETED,
                'collected_date' => $collectedDate,
                'collected_amount' => $amount,
                'collected_by_amil_id' => $collectorId,
                'donation_transaction_id' => $transaction?->id,
            ],
            organizationUnitId: $container->organization_unit_id,
        );

        // BR-PHM-10: jadwal otomatis berikutnya dari tanggal penjemputan selesai.
        $next = $this->scheduleService->createAutoSchedule($container, Carbon::parse($collectedDate), $user->id);

        return ['schedule' => $schedule, 'transaction' => $transaction, 'next_schedule' => $next];
    }

    /**
     * Menunda jadwal dengan alasan dan membuat jadwal pengganti di tanggal baru. Hanya untuk
     * Pundi/Kotak yang aktif.
     *
     * @return array{schedule: PickupSchedule, transaction: null, next_schedule: PickupSchedule}
     */
    private function postpone(User $user, ZiscoContainer $container, PickupSchedule $schedule, array $attributes): array
    {
        if (! $container->isActive()) {
            $this->conflict('RECORD', __('errors.pickup_schedule.container_not_active'), ['zisco_container_id' => $container->id]);
        }

        $reason = trim((string) $attributes['postponed_reason']);

        // Jadwal lama ditutup dulu supaya slot jadwal terbuka (BR-PHM-12) kosong untuk jadwal baru.
        $schedule->update(['status' => PickupSchedule::STATUS_POSTPONED, 'postponed_reason' => $reason]);

        $next = $this->scheduleService->createRescheduled($container, $schedule, $attributes['rescheduled_date'], $user->id);

        $schedule->update(['rescheduled_schedule_id' => $next->id]);

        $this->auditService->log(
            'pickup_schedule.postponed',
            $schedule,
            ['status' => PickupSchedule::STATUS_SCHEDULED],
            [
                'status' => PickupSchedule::STATUS_POSTPONED,
                'postponed_reason' => $reason,
                'rescheduled_schedule_id' => $next->id,
                'rescheduled_date' => $attributes['rescheduled_date'],
            ],
            organizationUnitId: $container->organization_unit_id,
        );

        return ['schedule' => $schedule, 'transaction' => null, 'next_schedule' => $next];
    }

    /** Mencatat log lalu menghentikan request dengan 409. */
    private function conflict(string $action, string $detail, array $context): never
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.$action.' => '.$traceId.' => record : REJECTED_CONFLICT',
            ['trace_id' => $traceId, ...$context]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', $detail),
        ]], 409));
    }
}
