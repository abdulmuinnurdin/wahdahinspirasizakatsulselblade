<?php

namespace App\Http\Requests\Api;

use App\Http\Services\PickupScheduleService;

/** Bagi tugas massal (FR-PHM-05): satu Amil untuk beberapa jadwal tanpa petugas. */
class BulkAssignPickupScheduleRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'pickup-schedule-assignments';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'data.attributes.amil_id' => ['required', 'integer', 'exists:amils,id'],
            'data.attributes.pickup_schedule_ids' => ['required', 'array', 'min:1', 'max:'.PickupScheduleService::BULK_ASSIGN_MAX],
            'data.attributes.pickup_schedule_ids.*' => ['integer', 'distinct'],
        ];
    }
}
