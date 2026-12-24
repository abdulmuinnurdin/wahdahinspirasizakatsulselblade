<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk menyetujui SPP. */
class ApproveProgramDisbursementRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-disbursements';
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
