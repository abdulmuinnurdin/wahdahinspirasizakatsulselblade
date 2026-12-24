<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat assignment Amil. */
class StoreAssignmentRequest extends JsonApiFormRequest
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
            // OQ-ASG-03 FIX: tidak boleh future-dated.
            'data.attributes.starts_at' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
