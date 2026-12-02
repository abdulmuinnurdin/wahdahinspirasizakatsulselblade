<?php

namespace App\Http\Requests\Api;

class StoreMembershipRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'organization-members';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.starts_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
