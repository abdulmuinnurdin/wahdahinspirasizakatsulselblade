<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Gerai. */
class UpdateOutletRequest extends JsonApiFormRequest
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
        $cityId = $this->input('data.attributes.city_id', $this->route('outlet')?->city_id);

        return [
            'data.attributes.city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'data.attributes.code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('outlets', 'code')->where('city_id', $cityId)->ignore($this->route('outlet')),
            ],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
