<?php

namespace App\Http\Requests\Api\TwoFactor;

use App\Http\Requests\Api\JsonApiFormRequest;

/** Validasi payload JSON:API untuk menonaktifkan 2FA. */
class DisableTwoFactorRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'two-factor-disables';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.password' => ['required', 'string'],
        ];
    }
}
