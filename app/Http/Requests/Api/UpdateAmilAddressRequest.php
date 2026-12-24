<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengubah alamat Amil. */
class UpdateAmilAddressRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-addresses';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.address_type' => ['sometimes', 'string', 'max:50'],
            'data.attributes.address' => ['sometimes', 'string'],
            'data.attributes.postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'data.attributes.is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
