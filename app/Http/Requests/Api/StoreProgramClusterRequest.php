<?php

namespace App\Http\Requests\Api;

class StoreProgramClusterRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-clusters';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.name' => ['required', 'string', 'max:255', 'unique:program_clusters,name'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
