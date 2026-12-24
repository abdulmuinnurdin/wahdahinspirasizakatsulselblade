<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Kota/Kabupaten. */
class StoreCityRequest extends JsonApiFormRequest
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
        return [
            'data.attributes.province_id' => ['required', 'integer', 'exists:provinces,id'],
            'data.attributes.code' => [
                'required', 'string', 'max:50',
                Rule::unique('cities', 'code')->where('province_id', $this->input('data.attributes.province_id')),
            ],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
