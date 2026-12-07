<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class StoreProgramRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'programs';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.program_field_id' => ['required', 'integer', 'exists:program_fields,id'],
            'data.attributes.name' => [
                'required', 'string', 'max:255',
                Rule::unique('programs', 'name')->where('program_field_id', $this->input('data.attributes.program_field_id')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
