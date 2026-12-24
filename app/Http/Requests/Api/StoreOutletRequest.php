<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Gerai. */
class StoreOutletRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'outlets';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.city_id' => ['required', 'integer', 'exists:cities,id'],
            'data.attributes.code' => [
                'required', 'string', 'max:50',
                Rule::unique('outlets', 'code')->where('city_id', $this->input('data.attributes.city_id')),
            ],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
