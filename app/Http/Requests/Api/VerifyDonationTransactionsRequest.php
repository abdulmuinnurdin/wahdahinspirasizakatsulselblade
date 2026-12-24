<?php

namespace App\Http\Requests\Api;

/**
 * Verifikasi Keuangan massal (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-09). Hanya
 * bentuk data; hak akses dan status per transaksi dicek DonationTransactionVerificationService.
 */
class VerifyDonationTransactionsRequest extends JsonApiFormRequest
{
    /** Batas jumlah transaksi per permintaan supaya lock tidak ditahan terlalu lama. */
    public const MAX_ITEMS = 100;

    protected function type(): string
    {
        return 'donation-transaction-verifications';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.transaction_ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'data.attributes.transaction_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }
}
