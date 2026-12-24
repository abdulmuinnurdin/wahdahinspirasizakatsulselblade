<?php

namespace App\Http\Requests\Api;

use App\Models\AnnualGoal\AnnualGoal;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Goals Tahunan. */
class UpdateAnnualGoalRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'annual-goals';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.year' => [
                'sometimes', 'integer', 'min:2000', 'max:2100',
                Rule::unique('annual_goals', 'year')->ignore($this->route('annualGoal')),
            ],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.target_amount' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.description' => ['nullable', 'string'],
            'data.attributes.status' => ['sometimes', Rule::in([
                AnnualGoal::STATUS_DRAFT, AnnualGoal::STATUS_ACTIVE, AnnualGoal::STATUS_CLOSED,
            ])],
        ];
    }
}
