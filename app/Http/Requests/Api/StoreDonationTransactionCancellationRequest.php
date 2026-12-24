<?php

namespace App\Http\Requests\Api;

/** Pengajuan Batal (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-26): alasan wajib. */
class StoreDonationTransactionCancellationRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'donation-transaction-cancellations';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.reason' => ['required', 'string', 'max:2000'],
        ];
    }
}
