<?php

namespace App\Http\Requests\Api;

/** Tolak Pengajuan Batal (BR-PHM-27): catatan keputusan WAJIB. */
class RejectDonationTransactionCancellationRequest extends JsonApiFormRequest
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
            'data.attributes.decision_note' => ['required', 'string', 'max:2000'],
        ];
    }
}
