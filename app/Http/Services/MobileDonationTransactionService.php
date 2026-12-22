<?php

namespace App\Http\Services;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use App\Support\TraceId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

/**
 * Kebutuhan khusus aplikasi Android Amil (.prd/feature/22-penghimpunan-transaksi.md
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
     * Transaksi yang dicatat $user (recorded_by), tetap dibatasi scope unit (BR-PHM-01) supaya
     * isi list konsisten dengan detail (Policy view).
     *
     * @param  array<string, mixed>  $filters  hasil parse controller (sudah di-whitelist)
     */
    public function myTransactions(User $user, array $filters, int $size, int $page): LengthAwarePaginator
    {
        return $this->myQuery($user, $filters)
            ->with([
                'organizationUnit:id,name',
                'donatur:id,donatur_code,name',
                'donaturCategory:id,name,fund_type',
                'campaign:id,name,program_id',
                'campaign.program:id,name,program_code',
                'paymentMethod:id,group,name',
                'receivingAccount:id,payment_method_id,account_number,account_name,organization_unit_id',
                'recordedBy:id,name',
            ])
            ->orderByDesc('received_date')
            ->orderByDesc('id')
            ->paginate($size, ['*'], 'page', $page);
    }

    /**
     * Ringkasan FR-PHM-08 mengikuti filter yang sama: total Berhasil (success +
     * cancel_requested), total Terverifikasi (terverifikasi dan belum Dibatalkan), dan total
     * Dibatalkan. Satu query agregat, tanpa memuat baris.
     *
     * @param  array<string, mixed>  $filters
     * @return array{success: array{count: int, amount: string}, verified: array{count: int, amount: string}, cancelled: array{count: int, amount: string}}
     */
    public function mySummary(User $user, array $filters): array
    {
        $counted = DonationTransaction::COUNTED_STATUSES;
        $placeholders = implode(',', array_fill(0, count($counted), '?'));

        $row = $this->myQuery($user, $filters)
            ->toBase()
            ->selectRaw("COALESCE(SUM(CASE WHEN status IN ({$placeholders}) THEN 1 ELSE 0 END), 0) AS success_count", $counted)
            ->selectRaw("COALESCE(SUM(CASE WHEN status IN ({$placeholders}) THEN amount ELSE 0 END), 0) AS success_amount", $counted)
            ->selectRaw('COALESCE(SUM(CASE WHEN verified_at IS NOT NULL AND status <> ? THEN 1 ELSE 0 END), 0) AS verified_count', [DonationTransaction::STATUS_CANCELLED])
            ->selectRaw('COALESCE(SUM(CASE WHEN verified_at IS NOT NULL AND status <> ? THEN amount ELSE 0 END), 0) AS verified_amount', [DonationTransaction::STATUS_CANCELLED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS cancelled_count', [DonationTransaction::STATUS_CANCELLED])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN amount ELSE 0 END), 0) AS cancelled_amount', [DonationTransaction::STATUS_CANCELLED])
            ->first();

        return [
            'success' => ['count' => (int) $row->success_count, 'amount' => $this->money($row->success_amount)],
            'verified' => ['count' => (int) $row->verified_count, 'amount' => $this->money($row->verified_amount)],
            'cancelled' => ['count' => (int) $row->cancelled_count, 'amount' => $this->money($row->cancelled_amount)],
        ];
    }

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

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<DonationTransaction>
     */
    private function myQuery(User $user, array $filters): Builder
    {
        $query = $this->transactionService->scopedQuery($user)->where('recorded_by', $user->id);

        foreach (['source', 'status', 'organization_unit_id', 'donatur_category_id', 'campaign_id', 'payment_method_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        if (filled($filters['received_date_from'] ?? null)) {
            $query->whereDate('received_date', '>=', $filters['received_date_from']);
        }

        if (filled($filters['received_date_to'] ?? null)) {
            $query->whereDate('received_date', '<=', $filters['received_date_to']);
        }

        if (($filters['verified'] ?? null) !== null) {
            $filters['verified'] ? $query->whereNotNull('verified_at') : $query->whereNull('verified_at');
        }

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('transaction_number', 'like', "%{$search}%")
                    ->orWhereHas('donatur', fn (Builder $d) => $d->where('name', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
