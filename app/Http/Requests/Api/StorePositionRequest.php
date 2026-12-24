<?php

namespace App\Http\Requests\Api;

use App\Models\OrganizationUnit\OrganizationUnit;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat jabatan. */
class StorePositionRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'positions';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => ['required', 'string', 'max:50', 'unique:positions,code'],
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
            // BR-POS-04: kosong/tidak dikirim = eligible di semua unit_type.
            'data.attributes.eligible_unit_types' => ['sometimes', 'array'],
            'data.attributes.eligible_unit_types.*' => [
                'distinct', 'string', Rule::in(array_keys(OrganizationUnit::EXPECTED_PARENT_TYPE)),
            ],
        ];
    }
}
