<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat tingkat pendidikan. */
class StoreEducationLevelRequest extends JsonApiFormRequest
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
            'data.attributes.code' => ['required', 'string', 'max:50', 'unique:education_levels,code'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.sort_order' => ['sometimes', 'integer', 'min:0'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
