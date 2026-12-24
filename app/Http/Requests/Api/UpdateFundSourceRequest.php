<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah sumber dana. */
class UpdateFundSourceRequest extends JsonApiFormRequest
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
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('fund_sources', 'name')->ignore($this->route('fundSource')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
