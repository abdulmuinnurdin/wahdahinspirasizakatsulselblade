<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Upload file (multipart/form-data) — bukan JsonApiFormRequest (skill msd-laravel-upload §3).
 * BR-MHK-11: kategori 'document' (disk privat), beda dari home_photo Donatur yang 'image' publik.
 */
class StoreMustahikHomePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = config('upload.categories.document');

        return [
            'home_photo' => ['required', 'file', 'mimes:'.implode(',', $category['mimes']), 'max:'.$category['max_kb']],
        ];
    }
}
