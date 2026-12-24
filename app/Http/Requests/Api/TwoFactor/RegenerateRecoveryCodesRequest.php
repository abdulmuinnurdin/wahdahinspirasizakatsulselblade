<?php

namespace App\Http\Requests\Api\TwoFactor;

use App\Http\Requests\Api\JsonApiFormRequest;

/** Validasi payload JSON:API untuk membuat ulang recovery code 2FA. */
class RegenerateRecoveryCodesRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'two-factor-recovery-code-regenerations';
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
