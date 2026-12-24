<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan\Concerns;

use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Normalisasi query `filter[...]` list Jadwal Penjemputan (FR-PHM-05): satu sumber untuk list
 * API dan export Excel, supaya nama & aturan filter sama di semua klien.
 */
trait ParsesPickupScheduleFilters
{
    /**
     * Memvalidasi query filter jadwal lalu mengubahnya menjadi array filter untuk service. Filter
     * kosong menjadi null.
     *
     * @return array<string, mixed>
     */
    private function scheduleFilters(Request $request): array
    {
        $request->validate([
            'filter.date_from' => ['nullable', 'date_format:Y-m-d'],
            'filter.date_to' => ['nullable', 'date_format:Y-m-d'],
            'filter.type' => ['nullable', Rule::in(ZiscoContainer::TYPES)],
            'filter.status' => ['nullable', Rule::in(PickupSchedule::FILTER_STATUSES)],
            'filter.unassigned' => ['nullable', 'boolean'],
        ]);

        return [
            'date_from' => $request->string('filter.date_from')->toString() ?: null,
            'date_to' => $request->string('filter.date_to')->toString() ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'type' => $request->string('filter.type')->toString() ?: null,
            'status' => $request->string('filter.status')->toString() ?: null,
            'amil_id' => $request->integer('filter.amil_id') ?: null,
            'unassigned' => $request->boolean('filter.unassigned'),
            'zisco_container_id' => $request->integer('filter.zisco_container_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ];
    }
}
