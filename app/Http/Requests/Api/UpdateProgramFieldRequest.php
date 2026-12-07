<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

class UpdateProgramFieldRequest extends JsonApiFormRequest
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
        $programClusterId = $this->input('data.attributes.program_cluster_id', $this->route('programField')?->program_cluster_id);

        return [
            'data.attributes.program_cluster_id' => ['sometimes', 'integer', 'exists:program_clusters,id'],
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('program_fields', 'name')->where('program_cluster_id', $programClusterId)->ignore($this->route('programField')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
