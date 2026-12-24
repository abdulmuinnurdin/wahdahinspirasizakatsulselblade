<?php

namespace App\Http\Requests\Api;

/**
 * Catat Transaksi Program (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-06). Validasi
 * bentuk data di sini; aturan bisnis (scope unit, Campaign per hierarki BR-PHM-18, Jenis
 * Dana BR-PHM-19, rekening BR-PHM-04/22) dicek di DonationTransactionService.
 */
class StoreDonationTransactionRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'donation-transactions';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Opsional: default unit assignment aktif pencatat (BR-PHM-02).
            'data.attributes.organization_unit_id' => ['nullable', 'integer', 'exists:organization_units,id'],
            'data.attributes.donatur_id' => ['required', 'integer'],
            'data.attributes.campaign_id' => ['nullable', 'integer'],
            'data.attributes.donatur_category_id' => ['nullable', 'integer'],
            'data.attributes.amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99', 'decimal:0,2'],
            // BR-PHM-21: boleh mundur tanpa batas, tidak boleh di masa depan. "Hari ini" menurut
            // zona waktu operasional (WITA), bukan app.timezone (UTC), supaya pencatatan pagi
            // hari tidak ditolak sebagai tanggal masa depan.
            'data.attributes.received_date' => [
                'required', 'date_format:Y-m-d',
                'before_or_equal:'.now(config('api-format.timezone'))->toDateString(),
            ],
            'data.attributes.payment_method_id' => ['required', 'integer'],
            'data.attributes.receiving_account_id' => ['nullable', 'integer'],
            'data.attributes.is_anonymous' => ['sometimes', 'boolean'],
            'data.attributes.notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
