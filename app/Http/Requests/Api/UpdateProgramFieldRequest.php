<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah bidang Program. */
class UpdateProgramFieldRequest extends JsonApiFormRequest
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
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('program_fields', 'name')->ignore($this->route('programField')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
