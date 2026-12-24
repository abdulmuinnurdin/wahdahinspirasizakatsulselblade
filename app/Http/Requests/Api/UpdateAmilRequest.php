<?php

namespace App\Http\Requests\Api;

use App\Rules\WhatsappNumberRule;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Amil. */
class UpdateAmilRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amils';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('amils', 'code')->ignore($this->route('amil')),
            ],
            'data.attributes.full_name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.place_of_birth' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.date_of_birth' => ['sometimes', 'nullable', 'date'],
            'data.attributes.phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            // OQ-WA-04: 08xxx / 62xxx / +62xxx diterima, disimpan ternormalisasi 62xxx (AmilService).
            'data.attributes.whatsapp_number' => ['sometimes', 'nullable', 'string', 'max:30', new WhatsappNumberRule],
            'data.attributes.started_at' => ['sometimes', 'nullable', 'date'],
            'data.attributes.status' => ['sometimes', 'string', 'max:50'],
        ];
    }
}
