<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk mengubah Rekening Penerimaan. */
class UpdateReceivingAccountRequest extends JsonApiFormRequest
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
        $account = $this->route('receivingAccount');

        return [
            // Metode & unit pemilik tidak bisa diubah: transaksi lama menunjuk rekening ini.
            // Salah pilih → nonaktifkan, lalu buat rekening baru.
            'data.attributes.payment_method_id' => ['prohibited'],
            'data.attributes.organization_unit_id' => ['prohibited'],
            'data.attributes.account_number' => [
                'sometimes', 'string', 'max:64',
                Rule::unique('receiving_accounts', 'account_number')->where('payment_method_id', $account?->payment_method_id)->ignore($account),
            ],
            'data.attributes.account_name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
