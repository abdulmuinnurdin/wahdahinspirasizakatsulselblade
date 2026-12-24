<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk memberikan role ke user. */
class AssignUserRoleRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'user-roles';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.role' => [
                'required', 'string',
                Rule::exists('roles', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
