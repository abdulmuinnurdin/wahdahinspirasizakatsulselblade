<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah jenis penyaluran. */
class UpdateDistributionTypeRequest extends JsonApiFormRequest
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
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('distribution_types', 'name')->ignore($this->route('distributionType')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
