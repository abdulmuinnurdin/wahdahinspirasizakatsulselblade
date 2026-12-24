<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk menandai SPP sudah dicairkan. */
class DisburseProgramDisbursementRequest extends JsonApiFormRequest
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
            // Tanggal pencairan aktual (FR-PRG-08); kosong = sekarang.
            'data.attributes.disbursed_at' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
