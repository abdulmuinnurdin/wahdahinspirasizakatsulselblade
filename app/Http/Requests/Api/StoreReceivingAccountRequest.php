<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Rekening Penerimaan. */
class StoreReceivingAccountRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'receiving-accounts';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Metode wajib non-tunai & aktif — dicek di ReceivingAccountService (BR-PHM-03).
            'data.attributes.payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'data.attributes.account_number' => [
                'required', 'string', 'max:64',
                Rule::unique('receiving_accounts', 'account_number')->where('payment_method_id', $this->input('data.attributes.payment_method_id')),
            ],
            'data.attributes.account_name' => ['required', 'string', 'max:255'],
            // Scope unit dicek di service (canAccessUnit).
            'data.attributes.organization_unit_id' => ['required', 'integer', 'exists:organization_units,id'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
