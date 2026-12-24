<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Provinsi. */
class StoreProvinceRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'provinces';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.country_id' => ['required', 'integer', 'exists:countries,id'],
            'data.attributes.code' => [
                'required', 'string', 'max:50',
                Rule::unique('provinces', 'code')->where('country_id', $this->input('data.attributes.country_id')),
            ],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
