<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateProgramRequest extends JsonApiFormRequest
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
        $programFieldId = $this->input('data.attributes.program_field_id', $this->route('program')?->program_field_id);

        return [
            'data.attributes.program_field_id' => ['sometimes', 'integer', 'exists:program_fields,id'],
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('programs', 'name')->where('program_field_id', $programFieldId)->ignore($this->route('program')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
