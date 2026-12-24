<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk menolak SPP. */
class RejectProgramDisbursementRequest extends JsonApiFormRequest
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
            // AC-PRG-08: reject WAJIB beralasan.
            'data.attributes.decision_note' => ['required', 'string', 'max:2000'],
        ];
    }
}
