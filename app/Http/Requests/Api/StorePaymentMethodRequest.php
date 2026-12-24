<?php

namespace App\Http\Requests\Api;

use App\Models\PaymentMethod\PaymentMethod;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat metode pembayaran. */
class StorePaymentMethodRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'payment-methods';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // BR-PHM-03: grup cash hanya berisi "Tunai" dari seeder, tidak bisa ditambah.
            'data.attributes.group' => ['required', 'string', Rule::in(PaymentMethod::CREATABLE_GROUPS)],
            'data.attributes.name' => [
                'required', 'string', 'max:255',
                Rule::unique('payment_methods', 'name')->where('group', $this->input('data.attributes.group')),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
