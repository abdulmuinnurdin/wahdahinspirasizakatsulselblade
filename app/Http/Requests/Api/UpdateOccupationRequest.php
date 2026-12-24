<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah pekerjaan. */
class UpdateOccupationRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'occupations';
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
                Rule::unique('occupations', 'name')->ignore($this->route('occupation')),
            ],
            'data.attributes.is_entrepreneur' => ['sometimes', 'boolean'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
