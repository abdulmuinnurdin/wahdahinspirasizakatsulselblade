<?php

namespace App\Http\Requests\Api;

class StoreAmilRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'amils';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // BR-AMIL-01/03: satu user maksimal satu amils.
            'data.attributes.user_id' => ['required', 'integer', 'exists:users,id', 'unique:amils,user_id'],
            'data.attributes.code' => ['required', 'string', 'max:50', 'unique:amils,code'],
            'data.attributes.full_name' => ['required', 'string', 'max:255'],
            'data.attributes.place_of_birth' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.date_of_birth' => ['sometimes', 'nullable', 'date'],
            'data.attributes.phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'data.attributes.started_at' => ['sometimes', 'nullable', 'date'],
            // BR-AMIL-04/BR-MEM-07: opsional, sekaligus buat membership dalam transaction yang sama.
            'data.attributes.create_membership' => ['sometimes', 'boolean'],
            'data.attributes.membership_starts_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
