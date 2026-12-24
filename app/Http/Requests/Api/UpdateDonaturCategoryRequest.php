<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Kategori Donatur. */
class UpdateDonaturCategoryRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'donatur-categories';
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
                Rule::unique('donatur_categories', 'name')->ignore($this->route('donaturCategory')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
