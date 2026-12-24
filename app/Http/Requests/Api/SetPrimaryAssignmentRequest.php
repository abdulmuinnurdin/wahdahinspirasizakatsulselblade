<?php

namespace App\Http\Requests\Api;

/**
 * Validasi payload JSON:API untuk menjadikan sebuah assignment sebagai yang utama. Alasan wajib
 * diisi.
 */
class SetPrimaryAssignmentRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-assignments';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.reason' => ['required', 'string', 'max:500'],
        ];
    }
}
