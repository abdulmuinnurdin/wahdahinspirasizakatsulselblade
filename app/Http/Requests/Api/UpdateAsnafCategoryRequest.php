<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah kategori asnaf. */
class UpdateAsnafCategoryRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'asnaf-categories';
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
                Rule::unique('asnaf_categories', 'name')->ignore($this->route('asnafCategory')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
