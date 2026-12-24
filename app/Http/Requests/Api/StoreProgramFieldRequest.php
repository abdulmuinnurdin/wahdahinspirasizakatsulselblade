<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat bidang Program. */
class StoreProgramFieldRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-fields';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255', Rule::unique('program_fields', 'name')],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
