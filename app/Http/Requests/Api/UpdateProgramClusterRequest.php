<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah cluster Program. */
class UpdateProgramClusterRequest extends JsonApiFormRequest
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
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('program_clusters', 'name')->ignore($this->route('programCluster')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
