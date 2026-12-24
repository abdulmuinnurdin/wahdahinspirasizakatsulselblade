<?php

namespace App\Http\Services;

use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Kebutuhan khusus aplikasi Android Amil (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-11 butir 4–5) yang belum dipenuhi DonationTransactionService: "transaksi yang saya
 * catat" beserta filter + ringkasan FR-PHM-08, dan lookup Metode/Rekening yang sah untuk
 * unit pencatat tanpa permission master. Pencatatan, detail, dan Pengajuan Batal tetap lewat
 * service yang sudah ada (tidak diduplikasi).
 */
class MobileDonationTransactionService
{
    /**
     * @var string
     */
    protected $headerLog = '[MobileDonationTransactionService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'api';

    public function __construct(
        private DonationTransactionService $transactionService,
        private ReceivingAccountService $receivingAccountService,
    ) {}

    /**
     * Lookup form Android (FR-PHM-11 butir 4): Metode Pembayaran aktif, dan untuk metode
     * non-tunai Rekening Penerimaan aktif milik unit pencatat atau unit di atasnya (BR-PHM-04).
     * Unit pencatat di-resolve dengan aturan yang sama dengan saat menyimpan (BR-PHM-02).
     *
     * @return array{organization_unit_id: int, payment_methods: Collection<int, PaymentMethod>, receiving_accounts: \Illuminate\Support\Collection<int, ReceivingAccount>}
     */
    public function paymentOptions(User $user, mixed $requestedUnitId): array
    {
        $traceId = TraceId::current();

        $unitId = $this->transactionService->resolveRecordingUnit($user, $requestedUnitId, 'filter.organization_unit_id');

        // Tunai di urutan pertama (pilihan paling sering di lapangan), sisanya per nama.
        $methods = PaymentMethod::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->sortBy(fn (PaymentMethod $method) => $method->isCash() ? 0 : 1)
            ->values();

        // Rekening hanya untuk metode non-tunai yang masih aktif (grup cash tidak punya rekening, BR-PHM-03).
        $activeMethodIds = $methods->reject(fn (PaymentMethod $method) => $method->isCash())->modelKeys();
        $accounts = $this->receivingAccountService->usableFor($user, $unitId)
            ->filter(fn ($account) => in_array($account->payment_method_id, $activeMethodIds, true))
            ->values();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'PAYMENT_OPTIONS => '.$traceId.' => paymentOptions : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'organization_unit_id' => $unitId, 'payment_methods' => $methods->count(), 'receiving_accounts' => $accounts->count()]
        );

        return ['organization_unit_id' => $unitId, 'payment_methods' => $methods, 'receiving_accounts' => $accounts];
    }
}
