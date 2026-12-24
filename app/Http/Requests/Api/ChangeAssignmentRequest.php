<?php

namespace App\Http\Requests\Api;

/**
 * Validasi payload JSON:API untuk memindahkan assignment Amil ke unit/jabatan lain. Alasan wajib
 * diisi.
 */
class ChangeAssignmentRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amil-assignments';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.organization_unit_id' => ['required', 'integer', 'exists:organization_units,id'],
            'data.attributes.position_id' => ['required', 'integer', 'exists:positions,id'],
            'data.attributes.reason' => ['required', 'string', 'max:500'],
            'data.attributes.starts_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
        ];
    }
}
