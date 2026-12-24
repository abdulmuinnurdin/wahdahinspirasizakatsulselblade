<?php

namespace App\Http\Requests\Api;

use App\Models\ProgramCampaign\ProgramCampaign;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Campaign. */
class StoreProgramCampaignRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-campaigns';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.program_id' => ['required', 'integer', 'exists:programs,id'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.start_date' => ['nullable', 'date'],
            'data.attributes.end_date' => ['nullable', 'date', 'after_or_equal:data.attributes.start_date'],
            'data.attributes.target_amount' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.description' => ['nullable', 'string'],
            'data.attributes.status' => ['sometimes', Rule::in(ProgramCampaign::STATUSES)],
        ];
    }
}
