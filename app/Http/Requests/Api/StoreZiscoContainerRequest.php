<?php

namespace App\Http\Requests\Api;

use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Validation\Rule;

/** Validasi payload JSON:API untuk membuat Pundi/Kotak. */
class StoreZiscoContainerRequest extends JsonApiFormRequest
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
            'data.attributes.type' => ['required', 'string', Rule::in(ZiscoContainer::TYPES)],
            // Scope Donatur, jenis bukan Individu untuk Kotak Amal (BR-PHM-05), unit dalam scope,
            // dan Petugas Langganan di unit pemilik dicek di ZiscoContainerService.
            'data.attributes.donatur_id' => ['required', 'integer', 'exists:donaturs,id'],
            'data.attributes.organization_unit_id' => ['nullable', 'integer', 'exists:organization_units,id'],
            'data.attributes.placed_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'data.attributes.pickup_interval_days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'data.attributes.preferred_amil_id' => ['nullable', 'integer', 'exists:amils,id'],
            'data.attributes.location_note' => ['nullable', 'string', 'max:255'],
            // Kode & status dibuat sistem (§4.3).
            'data.attributes.code' => ['prohibited'],
            'data.attributes.status' => ['prohibited'],
        ];
    }
}
