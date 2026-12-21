<?php

namespace App\Http\Requests\Api;

use App\Models\DeviceToken\DeviceToken;
use Illuminate\Validation\Rule;

/** Daftarkan token FCM perangkat milik user yang login (PRD 21 Q8). */
class StoreDeviceTokenRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'device-tokens';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.token' => ['required', 'string', 'max:512'],
            'data.attributes.platform' => ['required', 'string', Rule::in(DeviceToken::PLATFORMS)],
        ];
    }
}
