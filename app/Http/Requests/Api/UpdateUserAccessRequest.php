<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengubah access scope user. */
class UpdateUserAccessRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'user-accesses';
    }

    public function authorize(): bool
    {
        return true;
    }

    /** access_level_id/organization_unit_id/user_id immutable setelah create. */
    public function rules(): array
    {
        return [
            'data.attributes.starts_at' => ['sometimes', 'nullable', 'date'],
            'data.attributes.ends_at' => ['sometimes', 'nullable', 'date', 'after_or_equal:data.attributes.starts_at'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
