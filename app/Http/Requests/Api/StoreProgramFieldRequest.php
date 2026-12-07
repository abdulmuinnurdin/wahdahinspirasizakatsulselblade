<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class StoreProgramFieldRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-fields';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.program_cluster_id' => ['required', 'integer', 'exists:program_clusters,id'],
            'data.attributes.name' => [
                'required', 'string', 'max:255',
                Rule::unique('program_fields', 'name')->where('program_cluster_id', $this->input('data.attributes.program_cluster_id')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
