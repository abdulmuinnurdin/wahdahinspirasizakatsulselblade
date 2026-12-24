<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah metode pembayaran. */
class UpdatePaymentMethodRequest extends JsonApiFormRequest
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
        $paymentMethod = $this->route('paymentMethod');

        return [
            // Grup tidak bisa diubah: transaksi lama bergantung pada grupnya (tunai vs non-tunai).
            'data.attributes.group' => ['prohibited'],
            'data.attributes.name' => [
                'sometimes', 'string', 'max:255',
                Rule::unique('payment_methods', 'name')->where('group', $paymentMethod?->group)->ignore($paymentMethod),
            ],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
