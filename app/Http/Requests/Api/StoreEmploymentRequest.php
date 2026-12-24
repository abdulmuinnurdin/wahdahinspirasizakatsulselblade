<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat hubungan kerja Amil. */
class StoreEmploymentRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-employments';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Test Scenario PRD 08: employment_type nonaktif tidak boleh dipilih untuk employment baru.
            'data.attributes.employment_type_id' => [
                'required', 'integer',
                Rule::exists('employment_types', 'id')->where('is_active', true),
            ],
            'data.attributes.starts_at' => ['sometimes', 'nullable', 'date'],
            'data.attributes.contract_number' => ['sometimes', 'nullable', 'string', 'max:100'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
