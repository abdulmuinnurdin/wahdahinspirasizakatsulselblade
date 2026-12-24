<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah tingkat pendidikan. */
class UpdateEducationLevelRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'education-levels';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('education_levels', 'code')->ignore($this->route('educationLevel')),
            ],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.sort_order' => ['sometimes', 'integer', 'min:0'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
