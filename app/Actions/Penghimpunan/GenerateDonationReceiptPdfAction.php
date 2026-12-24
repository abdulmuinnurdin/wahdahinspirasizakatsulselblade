<?php

namespace App\Actions\Penghimpunan;

use App\Models\DonationTransaction\DonationTransaction;
use App\Support\ApiFormat;
use App\Support\Terbilang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Kwitansi PDF satu Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-C-01..09).
 *
 * On-demand, tidak disimpan ke disk: transaksi tidak pernah diedit (ADR 0003), jadi PDF yang
 * dibuat ulang selalu sama isinya. Nomor kwitansi = nomor transaksi (Q32), tidak ada penomoran
 * terpisah. Syarat status (bukan `cancelled`) dicek DonationTransactionService::receipt() sebelum
 * Action ini dipanggil.
 */
class GenerateDonationReceiptPdfAction
{
    /** Dokumen resmi: selalu bahasa Indonesia (CR-C-09), tidak ikut bahasa user yang mencetak. */
    public const LOCALE = 'id';

    public function execute(DonationTransaction $transaction): string
    {
        return Pdf::loadView('pdf.penghimpunan.receipt', $this->viewData($transaction))
            ->setPaper('a5', 'portrait')
            ->output();
    }

    public function filename(DonationTransaction $transaction): string
    {
        return __('penghimpunan.receipt.filename', ['number' => $transaction->transaction_number], self::LOCALE);
    }

    /**
     * Data yang masuk template, dipisah dari render supaya isi kwitansi bisa dites tanpa membaca
     * biner PDF (msd-laravel-pdf-generation §6).
     *
     * @return array<string, mixed>
     */
    public function viewData(DonationTransaction $transaction): array
    {
        $transaction->loadMissing([
            'organizationUnit:id,name,logo_path',
            'donatur:id,name',
            'donaturCategory:id,name',
            'campaign:id,name,program_id',
            'campaign.program:id,name',
            'paymentMethod:id,name',
            'receivingAccount:id,account_number,account_name',
            'recordedBy:id,name',
        ]);

        $campaign = $transaction->campaign;
        $account = $transaction->receivingAccount;

        return [
            'locale' => self::LOCALE,
            'unitName' => $transaction->organizationUnit?->name,
            'logoPath' => $this->logoPath($transaction),
            'number' => $transaction->transaction_number,
            'receivedDate' => $transaction->received_date?->copy()->locale(self::LOCALE)->translatedFormat('j F Y'),
            // BR-PHM-23 / CR-C-07: Hamba Allah selalu menyembunyikan identitas Donatur di kwitansi.
            'donorName' => $transaction->is_anonymous
                ? __('penghimpunan.receipt.anonymous_name', [], self::LOCALE)
                : $transaction->donatur?->name,
            'amount' => ApiFormat::rupiah($transaction->amount),
            'amountInWords' => Terbilang::rupiah((string) $transaction->amount),
            'fundType' => $transaction->donaturCategory?->name,
            'campaign' => $campaign
                ? $campaign->name.($campaign->program ? ' - '.$campaign->program->name : '')
                : null,
            'paymentMethod' => $transaction->paymentMethod?->name,
            'receivingAccount' => $account ? $account->account_name.' - '.$account->account_number : null,
            'receivedBy' => $transaction->recordedBy?->name,
            'issuedAt' => now(config('api-format.timezone'))->locale(self::LOCALE)->translatedFormat('j F Y, H:i'),
        ];
    }

    /** dompdf tidak mengambil gambar lewat HTTP, jadi logo dirujuk sebagai path file lokal. */
    private function logoPath(DonationTransaction $transaction): ?string
    {
        $path = $transaction->organizationUnit?->logo_path;

        if (! $path) {
            return null;
        }

        $disk = Storage::disk(config('upload.categories.image.disk'));

        return $disk->exists($path) ? $disk->path($path) : null;
    }
}
