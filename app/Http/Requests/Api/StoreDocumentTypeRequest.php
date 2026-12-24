<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat jenis dokumen. */
class StoreDocumentTypeRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'document-types';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => ['required', 'string', 'max:50', 'unique:document_types,code'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
