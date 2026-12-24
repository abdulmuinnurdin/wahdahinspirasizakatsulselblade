<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengakhiri assignment Amil. */
class EndAssignmentRequest extends JsonApiFormRequest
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
            // OQ-ASG-05 FIX: reason wajib diisi untuk end assignment.
            'data.attributes.reason' => ['required', 'string', 'max:500'],
            'data.attributes.ends_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
