<?php

namespace App\Http\Requests\Api;

class StoreBusinessFieldRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'business-fields';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:business_fields,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
