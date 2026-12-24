<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengubah Pundi/Kotak. */
class UpdateZiscoContainerRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'zisco-containers';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // FR-PHM-03: hanya periode, Petugas Langganan, dan catatan lokasi yang bisa diubah.
            // Pundi/Kotak tidak pernah dipindah ke Donatur/unit lain (BR-PHM-06); status lewat
            // endpoint withdraw / mark-lost.
            'data.attributes.pickup_interval_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'data.attributes.preferred_amil_id' => ['sometimes', 'nullable', 'integer', 'exists:amils,id'],
            'data.attributes.location_note' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.type' => ['prohibited'],
            'data.attributes.code' => ['prohibited'],
            'data.attributes.donatur_id' => ['prohibited'],
            'data.attributes.organization_unit_id' => ['prohibited'],
            'data.attributes.placed_at' => ['prohibited'],
            'data.attributes.status' => ['prohibited'],
            'data.attributes.status_note' => ['prohibited'],
        ];
    }
}
