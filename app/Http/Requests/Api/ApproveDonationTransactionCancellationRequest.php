<?php

namespace App\Http\Requests\Api;

/** Setujui Pengajuan Batal (BR-PHM-27): catatan keputusan opsional. */
class ApproveDonationTransactionCancellationRequest extends JsonApiFormRequest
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
            'data.attributes.decision_note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
