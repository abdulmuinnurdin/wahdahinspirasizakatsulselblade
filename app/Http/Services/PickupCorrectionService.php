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
use Illuminate\Support\Facades\Log;

/**
 * "Catat koreksi" hasil Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-28,
 * ADR 0003): Transaksi Zisco pengganti dengan `pickup_schedule_id` yang sama, tanpa membuat
 * jadwal baru dan tanpa membuka ulang jadwalnya. Transaksi lama dibatalkan lebih dulu lewat
 * Pengajuan Batal, sehingga setiap koreksi menyisakan dua baris yang bisa ditelusuri.
 *
 * Syarat (dicek di bawah lock): jadwal `completed`, dan tidak ada transaksi jadwal itu yang
 * masih dihitung Berhasil (`success`/`cancel_requested`, BR-PHM-31) supaya hasil satu jadwal
 * tidak terhitung dobel. Jadwal Rp0 yang ternyata ada isinya juga dikoreksi lewat sini.
 *
 * Urutan lock sama dengan PickupResultService: Pundi/Kotak → jadwal → transaksi jadwal itu
 * (keputusan Pengajuan Batal mengunci baris transaksi yang sama, jadi keduanya berurutan).
 * Retry dengan Idempotency-Key yang sama dijawab middleware `idempotent`.
 */
class PickupCorrectionService
{
    /**
     * @var string
     */
    protected $headerLog = '[PickupCorrectionService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private ZiscoTransactionService $ziscoTransactionService,
        private AuditService $auditService,
    ) {}

    /**
     * Mencatat transaksi pengganti untuk jadwal selesai yang semua transaksinya sudah tidak
     * terhitung. Jadwalnya sendiri tidak diubah. Balas 409 kalau syaratnya tidak terpenuhi.
     *
     * @param  array{amount: mixed, notes: string}  $attributes
     */
    public function record(User $user, PickupSchedule $schedule, array $attributes): DonationTransaction
    {
        $traceId = TraceId::current();
        $amount = number_format((float) $attributes['amount'], 2, '.', '');
        $notes = trim((string) $attributes['notes']);

        $transaction = TransactionRetry::run(function () use ($user, $schedule, $amount, $notes) {
            $container = ZiscoContainer::query()->lockForUpdate()->findOrFail($schedule->zisco_container_id);
            $locked = PickupSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($locked->status !== PickupSchedule::STATUS_COMPLETED) {
                $this->conflict(__('errors.pickup_correction.not_completed'), ['pickup_schedule_id' => $locked->id, 'status' => $locked->status]);
            }

            $existing = DonationTransaction::query()
                ->where('pickup_schedule_id', $locked->id)
                ->lockForUpdate()
                ->get(['id', 'status']);

            if ($existing->whereIn('status', DonationTransaction::COUNTED_STATUSES)->isNotEmpty()) {
                $this->conflict(__('errors.pickup_correction.counted_transaction_exists'), [
                    'pickup_schedule_id' => $locked->id,
                    'counted_transaction_ids' => $existing->whereIn('status', DonationTransaction::COUNTED_STATUSES)->pluck('id')->all(),
                ]);
            }

            // BR-PHM-16: received_date = tanggal penjemputan (tanggal operasional saat jadwal selesai).
            $receivedDate = $locked->completed_at
                ->copy()
                ->setTimezone(config('api-format.timezone'))
                ->toDateString();

            $transaction = $this->ziscoTransactionService->create($container, $locked, $user, $amount, $receivedDate, $notes);

            // BR-PHM-29: Unit Pemilik Log = unit pemilik Pundi/Kotak. Jadwal tidak diubah.
            $this->auditService->log(
                'pickup_schedule.corrected',
                $locked,
                null,
                [
                    'donation_transaction_id' => $transaction->id,
                    'transaction_number' => $transaction->transaction_number,
                    'amount' => $amount,
                    'received_date' => $receivedDate,
                    'replaced_transaction_ids' => $existing->pluck('id')->all(),
                    'notes' => $notes,
                ],
                organizationUnitId: $container->organization_unit_id,
            );

            return $transaction;
        });

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => record : SUCCESS',
            [
                'trace_id' => $traceId,
                'pickup_schedule_id' => $schedule->id,
                'donation_transaction_id' => $transaction->id,
            ]
        );

        return $transaction;
    }

    /** Mencatat log lalu menghentikan request dengan 409. */
    private function conflict(string $detail, array $context): never
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->warning(
            $this->headerLog.'CREATE => '.$traceId.' => record : REJECTED_CONFLICT',
            ['trace_id' => $traceId, ...$context]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', $detail),
        ]], 409));
    }
}
