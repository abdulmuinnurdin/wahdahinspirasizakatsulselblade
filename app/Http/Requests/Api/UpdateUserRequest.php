<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah user. */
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

    /** §25 D-03: pesan generik, juga saat email milik Akun Terhapus. */
    public function messages(): array
    {
        return [
            'data.attributes.email.unique' => __('validation.email_taken'),
        ];
    }
}
