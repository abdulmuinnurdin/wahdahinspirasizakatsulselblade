<?php

namespace App\Http\Services;

use App\JsonApi\JsonApi;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonationTransaction\DonationTransactionCancellation;
use App\Models\User;
use App\Notifications\DonationTransactionCancellationNotification;
use App\Support\TraceId;
use App\Support\TransactionRetry;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;

/**
 * Pengajuan Batal & keputusan Keuangan (docs/prd/feature/22-penghimpunan-transaksi.md §4.6,
 * BR-PHM-26/27/29, FR-PHM-09/10). Transaksi tidak pernah dihapus (ADR 0003): yang berubah
 * hanya `status`, riwayat pengajuan tersimpan di `donation_transaction_cancellations`.
 *
 * Semua mutasi di dalam TransactionRetry + lockForUpdate() baris transaksi (lalu baris
 * pengajuan, urutan lock selalu sama) supaya dua pengajuan atau dua keputusan bersamaan
 * tidak sama-sama lolos cek status (msd-laravel-row-locking).
 */
class DonationTransactionCancellationService
{
    public const DECIDE_PERMISSION = 'donation-transaction.cancel-decide';

    private const GUARD = 'web';

    /**
     * @var string
     */
    protected $headerLog = '[DonationTransactionCancellationService] => ';

    /**
     * @var string
     */
    protected $channelLog = 'frontend';

    public function __construct(
        private OrganizationUnitAccessService $accessService,
        private AuditService $auditService,
    ) {}

    /** Pengajuan Batal terbuka dalam scope unit user, terlama dulu (FR-PHM-09). */
    public function listOpen(User $user, int $size, int $page): LengthAwarePaginator
    {
        return DonationTransactionCancellation::query()
            ->whereNull('decision')
            ->whereIn('donation_transaction_id', DonationTransaction::query()
                ->select('id')
                ->whereIn('organization_unit_id', $this->accessService->accessibleUnitIds($user)))
            ->with($this->relations())
            ->orderBy('requested_at')
            ->orderBy('id')
            ->paginate($size, ['*'], 'page', $page);
    }

    public function show(DonationTransactionCancellation $cancellation): DonationTransactionCancellation
    {
        return $cancellation->load($this->relations());
    }

    /**
     * BR-PHM-26: transaksi `success` (terverifikasi atau belum) → `cancel_requested`, dengan
     * alasan wajib. Hanya satu pengajuan terbuka per transaksi.
     */
    public function request(DonationTransaction $transaction, User $user, string $reason): DonationTransactionCancellation
    {
        $traceId = TraceId::current();

        [$locked, $cancellation] = TransactionRetry::run(function () use ($transaction, $user, $reason, $traceId) {
            $locked = DonationTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            $this->ensureRequestable($locked, $traceId);

            $cancellation = DonationTransactionCancellation::query()->create([
                'donation_transaction_id' => $locked->id,
                'requested_by' => $user->id,
                'reason' => $reason,
                'requested_at' => now(),
            ]);

            $locked->update(['status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);

            // BR-PHM-29: Unit Pemilik Log = unit pemilik transaksi.
            $this->auditService->log(
                'donation_transaction.cancel_requested',
                $locked,
                ['status' => DonationTransaction::STATUS_SUCCESS],
                [
                    'status' => DonationTransaction::STATUS_CANCEL_REQUESTED,
                    'cancellation_id' => $cancellation->id,
                    'reason' => $reason,
                ],
                $reason,
                null,
                $locked->organization_unit_id,
            );

            return [$locked, $cancellation];
        });

        // InAppNotification di-dispatch afterCommit; penerima dihitung di luar lock.
        $recipients = $this->deciderRecipients($locked);
        Notification::send($recipients, new DonationTransactionCancellationNotification($locked, $cancellation, 'requested', $user->id));

        Log::channel($this->channelLog)->info(
            $this->headerLog.'REQUEST => '.$traceId.' => request : SUCCESS',
            [
                'trace_id' => $traceId,
                'donation_transaction_id' => $locked->id,
                'cancellation_id' => $cancellation->id,
                'notified_user_ids' => $recipients->pluck('id')->all(),
            ]
        );

        return $this->show($cancellation);
    }

    /** BR-PHM-27: disetujui → transaksi `cancelled`. */
    public function approve(DonationTransactionCancellation $cancellation, User $user, ?string $note): DonationTransactionCancellation
    {
        return $this->decide($cancellation, $user, DonationTransactionCancellation::DECISION_APPROVED, $note, 'APPROVE');
    }

    /** BR-PHM-27: ditolak (catatan wajib, divalidasi FormRequest) → transaksi kembali `success`. */
    public function reject(DonationTransactionCancellation $cancellation, User $user, string $note): DonationTransactionCancellation
    {
        return $this->decide($cancellation, $user, DonationTransactionCancellation::DECISION_REJECTED, $note, 'REJECT');
    }

    /**
     * Pemegang permission keputusan batal yang unit pemiliknya ada di scope mereka, yaitu
     * di unit pemilik atau unit di atasnya (FR-PHM-10). Pengaju disaring InAppNotification.
     *
     * @return Collection<int, User>
     */
    public function deciderRecipients(DonationTransaction $transaction): Collection
    {
        // Model Permission (bukan nama) supaya scope tidak mencari di guard request (`sanctum`).
        $permission = Permission::query()
            ->where('name', self::DECIDE_PERMISSION)
            ->where('guard_name', self::GUARD)
            ->first();

        if ($permission === null) {
            return collect();
        }

        return User::query()->permission($permission)->get()
            ->filter(fn (User $user) => $this->accessService->canAccessUnit($user, $transaction->organization_unit_id))
            ->values();
    }

    /**
     * Memutuskan Pengajuan Batal: disetujui membuat transaksi `cancelled`, ditolak
     * mengembalikannya ke `success`. Transaksi dan pengajuan dikunci (lockForUpdate), lalu pengaju
     * diberi notifikasi setelah commit.
     */
    private function decide(
        DonationTransactionCancellation $cancellation,
        User $user,
        string $decision,
        ?string $note,
        string $function,
    ): DonationTransactionCancellation {
        $traceId = TraceId::current();
        $note = filled($note) ? $note : null;
        $newStatus = $decision === DonationTransactionCancellation::DECISION_APPROVED
            ? DonationTransaction::STATUS_CANCELLED
            : DonationTransaction::STATUS_SUCCESS;

        [$transaction, $locked] = TransactionRetry::run(function () use ($cancellation, $user, $decision, $note, $newStatus, $traceId, $function) {
            // Urutan lock sama dengan request(): transaksi dulu, baru pengajuan.
            $transaction = DonationTransaction::query()
                ->whereKey($cancellation->donation_transaction_id)
                ->lockForUpdate()
                ->firstOrFail();
            $locked = DonationTransactionCancellation::query()->whereKey($cancellation->id)->lockForUpdate()->firstOrFail();

            $this->ensureDecidable($transaction, $locked, $user, $traceId, $function);

            $locked->update([
                'decision' => $decision,
                'decided_by' => $user->id,
                'decision_note' => $note,
                'decided_at' => now(),
            ]);

            $transaction->update(['status' => $newStatus]);

            $this->auditService->log(
                $decision === DonationTransactionCancellation::DECISION_APPROVED
                    ? 'donation_transaction.cancel_approved'
                    : 'donation_transaction.cancel_rejected',
                $transaction,
                ['status' => DonationTransaction::STATUS_CANCEL_REQUESTED],
                [
                    'status' => $newStatus,
                    'cancellation_id' => $locked->id,
                    'decision' => $decision,
                    'decision_note' => $note,
                ],
                $note,
                $locked->requested_by,
                $transaction->organization_unit_id,
            );

            return [$transaction, $locked];
        });

        User::query()->find($locked->requested_by)?->notify(
            new DonationTransactionCancellationNotification($transaction, $locked, $decision, $user->id),
        );

        Log::channel($this->channelLog)->info(
            $this->headerLog.$function.' => '.$traceId.' => decide : SUCCESS',
            [
                'trace_id' => $traceId,
                'donation_transaction_id' => $transaction->id,
                'cancellation_id' => $locked->id,
                'decision' => $decision,
            ]
        );

        return $this->show($locked);
    }

    /** 409 bila transaksi sudah Dibatalkan atau masih punya pengajuan terbuka. */
    private function ensureRequestable(DonationTransaction $transaction, string $traceId): void
    {
        $reason = match (true) {
            $transaction->status === DonationTransaction::STATUS_CANCELLED => 'already_cancelled',
            $transaction->status === DonationTransaction::STATUS_CANCEL_REQUESTED,
            $transaction->cancellations()->whereNull('decision')->exists() => 'already_requested',
            default => null,
        };

        if ($reason !== null) {
            $this->reject409('REQUEST', 'request', $reason, $traceId, ['donation_transaction_id' => $transaction->id]);
        }
    }

    /** 403 bila pengaju memutuskan pengajuannya sendiri, 409 bila sudah diputus. */
    private function ensureDecidable(
        DonationTransaction $transaction,
        DonationTransactionCancellation $cancellation,
        User $user,
        string $traceId,
        string $function,
    ): void {
        $context = ['donation_transaction_id' => $transaction->id, 'cancellation_id' => $cancellation->id];

        if ((int) $cancellation->requested_by === (int) $user->id) {
            Log::channel($this->channelLog)->warning(
                $this->headerLog.$function.' => '.$traceId.' => decide : REJECTED_OWN_REQUEST',
                ['trace_id' => $traceId, ...$context]
            );

            throw new HttpResponseException(JsonApi::response(['errors' => [
                JsonApi::error(403, 'Forbidden', __('errors.donation_transaction_cancellation.own_request')),
            ]], 403));
        }

        if ($cancellation->decision !== null || $transaction->status !== DonationTransaction::STATUS_CANCEL_REQUESTED) {
            $this->reject409($function, 'decide', 'already_decided', $traceId, $context);
        }
    }

    /** @param  array<string, int>  $context */
    private function reject409(string $function, string $method, string $reason, string $traceId, array $context): never
    {
        Log::channel($this->channelLog)->warning(
            $this->headerLog.$function.' => '.$traceId.' => '.$method.' : REJECTED_'.strtoupper($reason),
            ['trace_id' => $traceId, ...$context]
        );

        throw new HttpResponseException(JsonApi::response(['errors' => [
            JsonApi::error(409, 'Conflict', __('errors.donation_transaction_cancellation.'.$reason)),
        ]], 409));
    }

    /** @return array<int, string> */
    private function relations(): array
    {
        return [
            'requestedBy:id,name',
            'decidedBy:id,name',
            'transaction.organizationUnit:id,name',
            'transaction.donatur:id,donatur_code,name',
            'transaction.donaturCategory:id,name,fund_type',
            'transaction.recordedBy:id,name',
        ];
    }
}
