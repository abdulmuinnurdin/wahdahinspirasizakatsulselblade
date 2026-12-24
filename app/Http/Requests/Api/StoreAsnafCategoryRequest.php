<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat kategori asnaf. */
class StoreAsnafCategoryRequest extends JsonApiFormRequest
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
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:asnaf_categories,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
