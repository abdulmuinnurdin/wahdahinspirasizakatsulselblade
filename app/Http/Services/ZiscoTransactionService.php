<?php

namespace App\Http\Services;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\PickupSchedule\PickupSchedule;
use App\Models\User;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\TraceId;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Transaksi Zisco (docs/prd/feature/22-penghimpunan-transaksi.md §4.5, BR-PHM-02/16/29).
 * Dipakai pencatatan hasil Penjemputan (ticket 10) dan nantinya transaksi koreksi (BR-PHM-28).
 * Tidak ada update/delete (ADR 0003).
 */
class ZiscoTransactionService
{
    /**
     * @var string
     */
    protected $headerLog = '[ZiscoTransactionService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private DonationTransactionNumberService $numberService,
        private AuditService $auditService,
    ) {}

    /**
     * BR-PHM-16: metode Tunai, Jenis Dana `infaq_unrestricted`, tanpa Campaign, `recorded_by` =
     * pencatat hasil, `received_date` = tanggal penjemputan. Unit pemilik = unit Pundi/Kotak
     * (BR-PHM-02). `donatur_id` hanya untuk pundi; Kotak Amal tanpa Donatur. Tidak memicu
     * auto-add Kategori Donatur (BR-PHM-30 hanya untuk Transaksi Program ber-Campaign).
     *
     * WAJIB dipanggil di dalam DB transaction pemanggil (nomor TRX memakai lock counter, BR-PHM-20).
     */
    public function create(
        ZiscoContainer $container,
        PickupSchedule $schedule,
        User $recorder,
        string $amount,
        string $receivedDate,
        ?string $notes = null,
    ): DonationTransaction {
        $traceId = TraceId::current();

        $transaction = DonationTransaction::query()->create([
            'transaction_number' => $this->numberService->next(),
            'source' => DonationTransaction::SOURCE_ZISCO,
            'organization_unit_id' => $container->organization_unit_id,
            'donatur_id' => $container->type === ZiscoContainer::TYPE_PUNDI ? $container->donatur_id : null,
            'zisco_container_id' => $container->id,
            'pickup_schedule_id' => $schedule->id,
            'donatur_category_id' => $this->fundTypeId(),
            'campaign_id' => null,
            'payment_method_id' => $this->cashMethodId(),
            'receiving_account_id' => null,
            'amount' => $amount,
            'received_date' => $receivedDate,
            'recorded_by' => $recorder->id,
            'is_anonymous' => false,
            'notes' => $notes,
            'status' => DonationTransaction::STATUS_SUCCESS,
        ]);

        // BR-PHM-29: Unit Pemilik Log = unit pemilik transaksi (= unit Pundi/Kotak).
        $this->auditService->log(
            'donation_transaction.created',
            $transaction,
            null,
            [
                'transaction_number' => $transaction->transaction_number,
                'source' => $transaction->source,
                'donatur_id' => $transaction->donatur_id,
                'zisco_container_id' => $container->id,
                'pickup_schedule_id' => $schedule->id,
                'donatur_category_id' => $transaction->donatur_category_id,
                'payment_method_id' => $transaction->payment_method_id,
                'amount' => (string) $transaction->amount,
                'received_date' => $transaction->received_date->toDateString(),
            ],
            null,
            null,
            $container->organization_unit_id,
        );

        Log::channel($this->channelLog)->info(
            $this->headerLog.'CREATE => '.$traceId.' => create : SUCCESS',
            [
                'trace_id' => $traceId,
                'donation_transaction_id' => $transaction->id,
                'transaction_number' => $transaction->transaction_number,
                'zisco_container_id' => $container->id,
                'pickup_schedule_id' => $schedule->id,
            ]
        );

        return $transaction;
    }

    /** Jenis Dana Zisco dicari lewat `fund_type`, bukan nama (§4.7). */
    private function fundTypeId(): int
    {
        $id = DonaturCategory::query()->where('fund_type', DonaturCategory::FUND_TYPE_INFAQ_UNRESTRICTED)->value('id');

        return $id !== null ? (int) $id : $this->missingMasterData('fund_type_infaq_unrestricted');
    }

    /** Grup `cash` hanya berisi "Tunai" (BR-PHM-03). */
    private function cashMethodId(): int
    {
        $id = PaymentMethod::query()->where('group', PaymentMethod::GROUP_CASH)->orderBy('id')->value('id');

        return $id !== null ? (int) $id : $this->missingMasterData('payment_method_cash');
    }

    /** Seed master hilang adalah kesalahan konfigurasi server, bukan kesalahan input user. */
    private function missingMasterData(string $what): never
    {
        $traceId = TraceId::current();

        Log::channel('urgent')->critical(
            $this->headerLog.'CREATE => '.$traceId.' => create : MISSING_MASTER_DATA',
            ['trace_id' => $traceId, 'missing' => $what]
        );

        throw new RuntimeException("Master data Transaksi Zisco tidak ditemukan: {$what}.");
    }
}
