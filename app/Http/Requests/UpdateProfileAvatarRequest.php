<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi unggahan avatar di halaman profil. */
class UpdateProfileAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = config('upload.categories.image');

        return [
            'avatar' => [
                'required',
                'file',
                'mimes:'.implode(',', $category['mimes']),
                'max:'.$category['max_kb'],
            ],
        ];
    }
}
