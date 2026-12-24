<?php

namespace App\Http\Requests\Api;

use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Organization Unit. */
class StoreOrganizationUnitRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'organization-units';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.unit_type' => ['required', 'string', Rule::in(array_keys(OrganizationUnit::EXPECTED_PARENT_TYPE))],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.code' => ['nullable', 'string', 'max:50'],
            'data.attributes.parent_id' => ['nullable', 'integer', 'exists:organization_units,id'],
            'data.attributes.country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'data.attributes.province_id' => ['nullable', 'integer', 'exists:provinces,id'],
            'data.attributes.city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'data.attributes.outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
