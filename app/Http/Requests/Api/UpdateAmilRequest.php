<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateAmilRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amils';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('amils', 'code')->ignore($this->route('amil')),
            ],
            'data.attributes.full_name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.place_of_birth' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.date_of_birth' => ['sometimes', 'nullable', 'date'],
            'data.attributes.phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'data.attributes.started_at' => ['sometimes', 'nullable', 'date'],
            'data.attributes.status' => ['sometimes', 'string', 'max:50'],
        ];
    }
}
