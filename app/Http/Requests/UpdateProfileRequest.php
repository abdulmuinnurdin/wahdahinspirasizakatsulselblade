<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi form profil user login: nama, email unik, dan password baru yang opsional. */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()->id),
            ],
            'password' => ['nullable', 'confirmed', 'min:8'],
        ];
    }

    /** §25 D-03: pesan generik, juga saat email milik Akun Terhapus. */
    public function messages(): array
    {
        return [
            'email.unique' => __('validation.email_taken'),
        ];
    }
}
