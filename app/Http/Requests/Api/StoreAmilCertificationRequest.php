<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat sertifikasi Amil. */
class StoreAmilCertificationRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-certifications';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.issuer' => ['required', 'string', 'max:255'],
            'data.attributes.certificate_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'data.attributes.issued_at' => ['required', 'date'],
            'data.attributes.expires_at' => ['sometimes', 'nullable', 'date'],
            // document_id harus dokumen yang SUDAH tertaut ke amil ini (amil_documents) — cegah
            // menempel dokumen privat milik amil lain.
            'data.attributes.document_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('amil_documents', 'document_id')->where('amil_id', $this->route('amil')?->id),
            ],
        ];
    }
}
