<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat jenis hubungan kerja. */
class StoreEmploymentTypeRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'employment-types';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => ['required', 'string', 'max:50', 'unique:employment_types,code'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
