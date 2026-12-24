<?php

namespace App\Notifications;

use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonationTransaction\DonationTransactionCancellation;
use App\Support\ApiFormat;
use InvalidArgumentException;

/**
 * Notifikasi Pengajuan Batal (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10):
 * - requested → pemegang `donation-transaction.cancel-decide` di unit pemilik + ancestor
 * - approved / rejected → pengaju (`requested_by`)
 * Pelaku tidak menerima Notifikasi aksinya sendiri (dicek InAppNotification::via()).
 * Data disalin saat dibuat, bukan model.
 */
class DonationTransactionCancellationNotification extends InAppNotification
{
    public const EVENTS = ['requested', 'approved', 'rejected'];

    public int $transactionId;

    public string $transactionNumber;

    public string $amount;

    public string $text;

    public function __construct(
        DonationTransaction $transaction,
        DonationTransactionCancellation $cancellation,
        public string $event,
        ?int $actorId = null,
    ) {
        if (! in_array($event, self::EVENTS, true)) {
            throw new InvalidArgumentException('Unknown cancellation notification event: '.$event);
        }

        parent::__construct($actorId);

        $this->transactionId = $transaction->id;
        $this->transactionNumber = (string) $transaction->transaction_number;
        $this->amount = (string) ApiFormat::rupiah($transaction->amount);
        // Pengajuan: alasan pengaju. Keputusan: catatan pemutus (bisa kosong bila disetujui).
        $this->text = (string) ($event === 'requested' ? $cancellation->reason : $cancellation->decision_note);
    }

    public function notificationType(): string
    {
        return 'donation_transaction.cancel_'.$this->event;
    }

    protected function title(): array
    {
        return ['key' => 'notification.donation_transaction_cancellation.'.$this->event.'_title'];
    }

    /**
     * Isi Notifikasi sebagai translation key dan params. Persetujuan tanpa catatan memakai teks
     * tersendiri.
     */
    protected function body(): array
    {
        $key = 'notification.donation_transaction_cancellation.'.$this->event.'_body';

        if ($this->event === 'approved' && $this->text === '') {
            $key .= '_without_note';
        }

        return ['key' => $key, 'params' => [
            'number' => $this->transactionNumber,
            'amount' => $this->amount,
            'text' => $this->text,
        ]];
    }

    protected function resource(): ?array
    {
        return ['type' => 'donation-transactions', 'id' => $this->transactionId];
    }

    protected function link(): ?array
    {
        return [
            'route' => 'penghimpunan.program-transactions.show',
            'encrypted' => ['donationTransaction' => $this->transactionId],
        ];
    }
}
