<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat riwayat pendidikan Amil. */
class StoreAmilEducationRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-educations';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // FR-EDU-02 (docs/prd/feature/04): education_level nonaktif tidak boleh dipilih untuk riwayat baru.
            'data.attributes.education_level_id' => [
                'required', 'integer',
                Rule::exists('education_levels', 'id')->where('is_active', true),
            ],
            'data.attributes.institution_name' => ['required', 'string', 'max:255'],
            'data.attributes.graduation_year' => ['sometimes', 'nullable', 'integer', 'min:1900', 'max:'.(date('Y') + 1)],
        ];
    }
}
