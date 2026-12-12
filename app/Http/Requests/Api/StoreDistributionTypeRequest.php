<?php

namespace App\Http\Requests\Api;

class StoreDistributionTypeRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'distribution-types';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:distribution_types,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
