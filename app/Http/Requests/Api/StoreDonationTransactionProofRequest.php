<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Upload bukti transfer (multipart/form-data) — bukan JsonApiFormRequest (skill msd-laravel-upload §3). */
class StoreDonationTransactionProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = config('upload.categories.document');

        return [
            'proof' => ['required', 'file', 'mimes:'.implode(',', $category['mimes']), 'max:'.$category['max_kb']],
        ];
    }
}
