<?php

namespace App\Http\Requests\Api;

/** Tetapkan/ganti Petugas Penjemputan satu jadwal (BR-PHM-13). */
class AssignPickupScheduleRequest extends JsonApiFormRequest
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
            // Assignment aktif di unit pemilik atau di bawahnya dicek di PickupScheduleService.
            'data.attributes.amil_id' => ['required', 'integer', 'exists:amils,id'],
        ];
    }
}
