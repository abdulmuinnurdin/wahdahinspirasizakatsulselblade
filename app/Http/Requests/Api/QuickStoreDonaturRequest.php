<?php

namespace App\Http\Requests\Api;

use Illuminate\Support\Arr;

/**
 * PRD 22 FR-PHM-06 (Tambah Donatur cepat): subset field Add Donatur PRD 14 — nama, no HP,
 * jenis, Kategori (min. 1), outlet. Aturan field & cek after() (jenis/kategori aktif)
 * diwarisi dari StoreDonaturRequest supaya validasinya tetap satu sumber. Outlet boleh
 * kosong bila `organization_unit_id` (unit pencatat) berupa Gerai — diselesaikan di
 * DonaturService::quickCreateAttributes().
 */
class QuickStoreDonaturRequest extends StoreDonaturRequest
{
    public function rules(): array
    {
        return Arr::only(parent::rules(), [
            'data.attributes.donatur_type_id',
            'data.attributes.donatur_category_ids',
            'data.attributes.donatur_category_ids.*',
            'data.attributes.name',
            'data.attributes.phone',
        ]) + [
            'data.attributes.outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'data.attributes.organization_unit_id' => ['nullable', 'integer', 'exists:organization_units,id'],
        ];
    }
}
