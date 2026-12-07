<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Upload file (multipart/form-data) — bukan JsonApiFormRequest (skill msd-laravel-upload §3). */
class StoreDonaturKtpPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = config('upload.categories.document');

        return [
            'ktp_photo' => ['required', 'file', 'mimes:'.implode(',', $category['mimes']), 'max:'.$category['max_kb']],
        ];
    }
}
