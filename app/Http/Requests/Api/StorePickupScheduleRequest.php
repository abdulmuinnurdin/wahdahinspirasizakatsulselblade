<?php

namespace App\Http\Requests\Api;

/** Jadwal manual (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-05, BR-PHM-12). */
class StorePickupScheduleRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'pickup-schedules';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Scope unit, Pundi/Kotak aktif, belum ada jadwal terbuka, dan petugas di unit
            // pemilik dicek di PickupScheduleService.
            'data.attributes.zisco_container_id' => ['required', 'integer'],
            'data.attributes.scheduled_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'data.attributes.amil_id' => ['nullable', 'integer', 'exists:amils,id'],
            // Asal, status, dan hasil penjemputan diisi sistem (§4.4).
            'data.attributes.origin' => ['prohibited'],
            'data.attributes.status' => ['prohibited'],
        ];
    }
}
