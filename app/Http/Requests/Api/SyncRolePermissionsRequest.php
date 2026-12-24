<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengganti seluruh permission sebuah role. */
class SyncRolePermissionsRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'roles';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.permissions' => ['required', 'array'],
            'data.attributes.permissions.*' => [
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
