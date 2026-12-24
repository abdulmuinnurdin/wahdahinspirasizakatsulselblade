<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\User;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * Verifikasi Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09, BR-PHM-25/29):
 * penanda terpisah dari status, diberikan pemegang `donation-transaction.verify` di unit
 * pemilik atau unit di atasnya, bukan oleh pencatatnya sendiri, tidak untuk transaksi
 * `cancelled`, dan tidak bisa dicabut. Baris transaksi di-lock (msd-laravel-row-locking)
 * supaya dua verifikator bersamaan tidak sama-sama lolos cek "belum diverifikasi".
 */
class DonationTransactionVerificationService
{
    /**
     * @var string
     */
    protected $headerLog = '[DonationTransactionVerificationService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    /** Alasan penolakan per transaksi (kunci errors.donation_transaction.verify_*). */
    public const REASON_NOT_FOUND = 'not_found';

    public const REASON_OWN_TRANSACTION = 'own_transaction';

    public const REASON_CANCELLED = 'cancelled';

    public const REASON_ALREADY_VERIFIED = 'already_verified';

    public function __construct(
        private DonationTransactionService $transactionService,
        private AuditService $auditService,
    ) {}

    /**
     * Verifikasi satu transaksi. Hak akses (permission + scope + bukan pencatat) sudah dicek
     * Policy `verify` di controller; di sini hanya status yang dicek ulang di bawah lock.
     * 409 bila transaksi sudah Dibatalkan atau sudah terverifikasi.
     */
    public function verify(User $user, DonationTransaction $transaction): DonationTransaction
    {
        $traceId = TraceId::current();

        $result = $this->process($user, [$transaction->id]);

        if ($result['rejected'] !== []) {
            $reason = $result['rejected'][0]['reason'];

            Log::channel($this->channelLog)->warning(
                $this->headerLog.'VERIFY => '.$traceId.' => verify : REJECTED_'.strtoupper($reason),
                ['trace_id' => $traceId, 'donation_transaction_id' => $transaction->id, 'user_id' => $user->id]
            );

            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(409, 'Conflict', __('errors.donation_transaction.verify_'.$reason), null, null, 'verify_'.$reason),
            ]], 409));
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'VERIFY => '.$traceId.' => verify : SUCCESS',
            ['trace_id' => $traceId, 'donation_transaction_id' => $transaction->id, 'user_id' => $user->id]
        );

        return $this->transactionService->show($result['verified']->first());
    }

    /**
     * Verifikasi massal: yang sah diproses, sisanya dilaporkan beserta alasannya (FR-PHM-09,
     * §7). Transaksi di luar scope dilaporkan sebagai "tidak ditemukan" supaya tidak membocorkan
     * keberadaannya.
     *
     * @param  array<int, int>  $transactionIds
     * @return array{verified: Collection<int, DonationTransaction>, rejected: array<int, array{id: string, transaction_number: string|null, reason: string, detail: string}>}
     */
    public function verifyMany(User $user, array $transactionIds): array
    {
        $traceId = TraceId::current();

        $result = $this->process($user, $transactionIds);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'VERIFY_MANY => '.$traceId.' => verifyMany : SUCCESS',
            [
                'trace_id' => $traceId,
                'user_id' => $user->id,
                'verified_ids' => $result['verified']->modelKeys(),
                'rejected' => array_map(fn (array $item) => $item['id'].':'.$item['reason'], $result['rejected']),
            ]
        );

        return $result;
    }

    /**
     * Memverifikasi banyak transaksi sekaligus dengan row lock. Yang tidak memenuhi syarat masuk
     * `rejected` beserta alasannya, tanpa menggagalkan yang lain.
     *
     * @param  array<int, int>  $transactionIds
     * @return array{verified: Collection<int, DonationTransaction>, rejected: array<int, array{id: string, transaction_number: string|null, reason: string, detail: string}>}
     */
    private function process(User $user, array $transactionIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $transactionIds)));
        sort($ids);

        return TransactionRetry::run(function () use ($user, $ids) {
            // Satu query, urut id ascending: urutan lock konsisten (row-locking §3).
            $locked = $this->transactionService->scopedQuery($user)
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $verified = new Collection;
            $rejected = [];
            $now = now();

            foreach ($ids as $id) {
                $transaction = $locked->get($id);
                $reason = $this->rejectionReason($user, $transaction);

                if ($reason !== null) {
                    $rejected[] = [
                        'id' => (string) $id,
                        'transaction_number' => $reason === self::REASON_NOT_FOUND ? null : $transaction->transaction_number,
                        'reason' => $reason,
                        'detail' => __('errors.donation_transaction.verify_'.$reason),
                    ];

                    continue;
                }

                // verified_* sengaja tidak fillable: hanya service ini yang mengisinya.
                $transaction->forceFill(['verified_at' => $now, 'verified_by' => $user->id])->save();

                // BR-PHM-29: Unit Pemilik Log = unit pemilik transaksi.
                $this->auditService->log(
                    'donation_transaction.verified',
                    $transaction,
                    ['verified_at' => null, 'verified_by' => null],
                    [
                        'transaction_number' => $transaction->transaction_number,
                        'status' => $transaction->status,
                        'verified_at' => $now->toIso8601String(),
                        'verified_by' => $user->id,
                    ],
                    null,
                    null,
                    $transaction->organization_unit_id,
                );

                $verified->push($transaction);
            }

            return ['verified' => $verified, 'rejected' => $rejected];
        });
    }

    /**
     * Alasan transaksi tidak bisa diverifikasi, atau null kalau boleh. Pencatat tidak boleh
     * memverifikasi transaksinya sendiri.
     */
    private function rejectionReason(User $user, ?DonationTransaction $transaction): ?string
    {
        return match (true) {
            $transaction === null => self::REASON_NOT_FOUND,
            (int) $transaction->recorded_by === (int) $user->id => self::REASON_OWN_TRANSACTION,
            $transaction->status === DonationTransaction::STATUS_CANCELLED => self::REASON_CANCELLED,
            $transaction->isVerified() => self::REASON_ALREADY_VERIFIED,
            // Lapis terakhir: Policy yang sama dengan verifikasi tunggal (permission + scope).
            Gate::forUser($user)->denies('verify', $transaction) => self::REASON_NOT_FOUND,
            default => null,
        };
    }
}
