<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Upload file (multipart/form-data) — BUKAN JsonApiFormRequest, body bukan JSON:API
 * (lihat skill msd-laravel-upload §3).
 */
class StoreAmilDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $category = config('upload.categories.document');

        return [
            'document' => ['required', 'file', 'mimes:'.implode(',', $category['mimes']), 'max:'.$category['max_kb']],
            // FR-DOC-02 (docs/prd/feature/04): document_type nonaktif tidak boleh dipilih untuk upload baru.
            'document_type_id' => [
                'required', 'integer',
                Rule::exists('document_types', 'id')->where('is_active', true),
            ],
            'expires_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
