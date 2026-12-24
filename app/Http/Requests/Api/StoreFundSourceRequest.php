<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat sumber dana. */
class StoreFundSourceRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'fund-sources';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:fund_sources,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
