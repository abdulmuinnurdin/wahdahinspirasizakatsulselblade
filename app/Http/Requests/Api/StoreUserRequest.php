<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat user. */
class StoreUserRequest extends JsonApiFormRequest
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
            'data.attributes.name' => ['required', 'string', 'max:150'],
            'data.attributes.email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'data.attributes.password' => ['required', 'string', 'min:8'],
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
