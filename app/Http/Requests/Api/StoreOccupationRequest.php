<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat pekerjaan. */
class StoreOccupationRequest extends JsonApiFormRequest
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
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:occupations,name'],
            'data.attributes.is_entrepreneur' => ['sometimes', 'boolean'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
