<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk menyelesaikan login 2FA. */
class TwoFactorChallengeRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'two-factor-challenges';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.challenge_token' => ['required', 'string'],
            'data.attributes.code' => ['required_without:data.attributes.recovery_code', 'nullable', 'string'],
            'data.attributes.recovery_code' => ['required_without:data.attributes.code', 'nullable', 'string'],
        ];
    }
}
