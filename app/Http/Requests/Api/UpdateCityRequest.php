<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Kota/Kabupaten. */
class UpdateCityRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'cities';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $provinceId = $this->input('data.attributes.province_id', $this->route('city')?->province_id);

        return [
            'data.attributes.province_id' => ['sometimes', 'integer', 'exists:provinces,id'],
            'data.attributes.code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('cities', 'code')->where('province_id', $provinceId)->ignore($this->route('city')),
            ],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
