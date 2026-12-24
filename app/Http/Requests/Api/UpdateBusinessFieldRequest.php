<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah bidang usaha. */
class UpdateBusinessFieldRequest extends JsonApiFormRequest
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
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('business_fields', 'name')->ignore($this->route('businessField')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
