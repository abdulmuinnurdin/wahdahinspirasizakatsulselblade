<?php

namespace App\Http\Requests\Api;

use App\Models\Program\Program;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Program. */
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
            'data.attributes.annual_goal_id' => ['required', 'integer', 'exists:annual_goals,id'],
            'data.attributes.cluster_id' => ['required', 'integer', 'exists:program_clusters,id'],
            'data.attributes.field_id' => ['required', 'integer', 'exists:program_fields,id'],
            // BR-PRG-15: satu Kategori Donatur per Program, wajib di form (OQ-DNT-18).
            'data.attributes.donatur_category_id' => ['required', 'integer', Rule::exists('donatur_categories', 'id')->where('is_active', true)],
            'data.attributes.organization_unit_id' => ['required', 'integer', 'exists:organization_units,id'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.description' => ['nullable', 'string'],
            'data.attributes.target_amount' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.status' => ['sometimes', Rule::in([
                Program::STATUS_DRAFT, Program::STATUS_ACTIVE, Program::STATUS_CLOSED,
            ])],
        ];
    }
}
