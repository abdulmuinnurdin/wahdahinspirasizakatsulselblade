<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateUserRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'users';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['sometimes', 'string', 'max:150'],
            'data.attributes.email' => [
                'sometimes', 'string', 'email', 'max:150',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'data.attributes.password' => ['sometimes', 'nullable', 'string', 'min:8'],
        ];
    }
}
