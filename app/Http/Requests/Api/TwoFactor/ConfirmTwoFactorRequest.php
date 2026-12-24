<?php

namespace App\Http\Requests\Api\TwoFactor;

use App\Http\Requests\Api\JsonApiFormRequest;

/** Validasi payload JSON:API untuk mengonfirmasi setup 2FA. */
class ConfirmTwoFactorRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'two-factor-confirmations';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.code' => ['required', 'string'],
        ];
    }
}
