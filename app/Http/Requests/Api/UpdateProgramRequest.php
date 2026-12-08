<?php

namespace App\Http\Requests\Api;

use App\Models\Program\Program;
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
        return [
            'data.attributes.annual_goal_id' => ['sometimes', 'integer', 'exists:annual_goals,id'],
            'data.attributes.cluster_id' => ['sometimes', 'integer', 'exists:program_clusters,id'],
            'data.attributes.field_id' => ['sometimes', 'integer', 'exists:program_fields,id'],
            'data.attributes.organization_unit_id' => ['sometimes', 'integer', 'exists:organization_units,id'],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.description' => ['nullable', 'string'],
            'data.attributes.target_amount' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.status' => ['sometimes', Rule::in([
                Program::STATUS_DRAFT, Program::STATUS_ACTIVE, Program::STATUS_CLOSED,
            ])],
        ];
    }
}
