<?php

namespace App\Http\Requests\Api;

/** Ubah tanggal jadwal terbuka (BR-PHM-12). Petugas diganti lewat endpoint assign. */
class UpdatePickupScheduleRequest extends JsonApiFormRequest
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
            'data.attributes.scheduled_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'data.attributes.amil_id' => ['prohibited'],
            'data.attributes.zisco_container_id' => ['prohibited'],
            'data.attributes.origin' => ['prohibited'],
            'data.attributes.status' => ['prohibited'],
        ];
    }
}
