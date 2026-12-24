<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Provinsi. */
class UpdateProvinceRequest extends JsonApiFormRequest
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
        $countryId = $this->input('data.attributes.country_id', $this->route('province')?->country_id);

        return [
            'data.attributes.country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'data.attributes.code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('provinces', 'code')->where('country_id', $countryId)->ignore($this->route('province')),
            ],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
