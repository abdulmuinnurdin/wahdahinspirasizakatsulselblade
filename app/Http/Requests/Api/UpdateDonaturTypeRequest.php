<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah jenis Donatur. */
class UpdateDonaturTypeRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'donatur-types';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('donatur_types', 'name')->ignore($this->route('donaturType')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
