<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Upload file (multipart/form-data) — ganti logo organisasi (opsional, bukan field wajib). */
class StoreOrganizationUnitLogoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = config('upload.categories.image');

        return [
            'logo' => ['required', 'file', 'mimes:'.implode(',', $category['mimes']), 'max:'.$category['max_kb']],
        ];
    }
}
