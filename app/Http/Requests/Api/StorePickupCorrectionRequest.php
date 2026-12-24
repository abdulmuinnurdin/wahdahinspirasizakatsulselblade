<?php

namespace App\Http\Requests\Api;

/**
 * "Catat koreksi" hasil Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-28):
 * nominal pengganti (> 0) dan alasan koreksi yang disimpan sebagai catatan transaksi.
 * Status jadwal dan transaksi lama dicek di PickupCorrectionService di bawah lock.
 */
class StorePickupCorrectionRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'pickup-corrections';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999999.99', 'decimal:0,2'],
            'data.attributes.notes' => ['required', 'string', 'max:1000'],
        ];
    }
}
