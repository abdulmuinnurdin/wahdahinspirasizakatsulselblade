<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan\Concerns;

use App\Models\ZiscoContainer\ZiscoContainer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Normalisasi query `filter[...]` list Pundi/Kotak (FR-PHM-03/04): satu sumber untuk list API
 * dan export Excel, supaya nama & aturan filter sama di semua klien.
 */
trait ParsesZiscoContainerFilters
{
    /**
     * Memvalidasi query filter Pundi/Kotak lalu mengubahnya menjadi array filter untuk service.
     * Filter kosong menjadi null.
     *
     * @return array{type: ?string, status: ?string, donatur_id: ?int, organization_unit_id: ?int, preferred_amil_id: ?int, search: ?string}
     */
    private function containerFilters(Request $request): array
    {
        $request->validate([
            'filter.type' => ['nullable', Rule::in(ZiscoContainer::TYPES)],
            'filter.status' => ['nullable', Rule::in(ZiscoContainer::STATUSES)],
        ]);

        return [
            'type' => $request->string('filter.type')->toString() ?: null,
            'status' => $request->string('filter.status')->toString() ?: null,
            'donatur_id' => $request->integer('filter.donatur_id') ?: null,
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'preferred_amil_id' => $request->integer('filter.preferred_amil_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ];
    }
}
