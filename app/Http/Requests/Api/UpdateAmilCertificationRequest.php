<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah sertifikasi Amil. */
class UpdateAmilCertificationRequest extends JsonApiFormRequest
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
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.issuer' => ['sometimes', 'string', 'max:255'],
            'data.attributes.certificate_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'data.attributes.issued_at' => ['sometimes', 'date'],
            'data.attributes.expires_at' => ['sometimes', 'nullable', 'date'],
            'data.attributes.document_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('amil_documents', 'document_id')->where('amil_id', $this->route('amil')?->id),
            ],
        ];
    }
}
