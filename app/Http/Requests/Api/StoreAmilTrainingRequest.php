<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat pelatihan Amil. */
class StoreAmilTrainingRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-trainings';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.organizer' => ['required', 'string', 'max:255'],
            'data.attributes.start_date' => ['required', 'date'],
            'data.attributes.end_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:data.attributes.start_date'],
            'data.attributes.expires_at' => ['sometimes', 'nullable', 'date'],
            'data.attributes.certificate_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'data.attributes.document_id' => [
                'sometimes', 'nullable', 'integer',
                Rule::exists('amil_documents', 'document_id')->where('amil_id', $this->route('amil')?->id),
            ],
        ];
    }
}
