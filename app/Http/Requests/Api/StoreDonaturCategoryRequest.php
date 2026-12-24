<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat Kategori Donatur. */
class StoreDonaturCategoryRequest extends JsonApiFormRequest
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
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:donatur_categories,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
