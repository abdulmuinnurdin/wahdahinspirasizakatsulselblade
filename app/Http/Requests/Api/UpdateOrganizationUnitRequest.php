<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengubah Organization Unit. */
class UpdateOrganizationUnitRequest extends JsonApiFormRequest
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
            // ASUMSI (OQ-ORG-01, 00PRD/features/01-master-organization.md): unit_type dan kolom
            // geografi tidak dapat diubah setelah unit dibuat. Jika ini keliru, ganti ke 'sometimes'.
            'data.attributes.unit_type' => ['prohibited'],
            'data.attributes.country_id' => ['prohibited'],
            'data.attributes.province_id' => ['prohibited'],
            'data.attributes.city_id' => ['prohibited'],
            'data.attributes.outlet_id' => ['prohibited'],
            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.code' => ['sometimes', 'nullable', 'string', 'max:50'],
            'data.attributes.parent_id' => ['sometimes', 'nullable', 'integer', 'exists:organization_units,id'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
