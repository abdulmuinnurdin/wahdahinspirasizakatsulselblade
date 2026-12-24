<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengakhiri hubungan kerja Amil. */
class EndEmploymentRequest extends JsonApiFormRequest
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
            'data.attributes.ends_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
