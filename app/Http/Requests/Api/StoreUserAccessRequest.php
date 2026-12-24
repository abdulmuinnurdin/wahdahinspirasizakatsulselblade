<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat access scope user. */
class StoreUserAccessRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'user-accesses';
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validasi level vs unit_type (BR-ACC-05/06/07) dilakukan di
     * UserAccessService, bukan di sini — butuh query join ke access_levels
     * dan organization_units (msd-laravel-folder: FormRequest tipis).
     */
    public function rules(): array
    {
        return [
            'data.attributes.access_level_id' => ['required', 'integer', 'exists:access_levels,id'],
            'data.attributes.organization_unit_id' => ['nullable', 'integer', 'exists:organization_units,id'],
            'data.attributes.starts_at' => ['nullable', 'date'],
            'data.attributes.ends_at' => ['nullable', 'date', 'after_or_equal:data.attributes.starts_at'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
