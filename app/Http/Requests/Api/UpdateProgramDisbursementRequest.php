<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk mengubah SPP. */
class UpdateProgramDisbursementRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'program-disbursements';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Kegiatan, unit pengaju, kode, dan status tidak bisa diubah lewat edit.
            'data.attributes.campaign_id' => ['prohibited'],
            'data.attributes.organization_unit_id' => ['prohibited'],
            'data.attributes.status' => ['prohibited'],
            'data.attributes.disbursement_code' => ['prohibited'],
            'data.attributes.activity_date' => ['sometimes', 'date'],
            'data.attributes.asnaf_category_id' => ['sometimes', 'integer', 'exists:asnaf_categories,id'],
            'data.attributes.mustahik_count' => ['sometimes', 'integer', 'min:0'],
            'data.attributes.pm_count' => ['sometimes', 'integer', 'min:0'],
            'data.attributes.requested_amount' => ['sometimes', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'data.attributes.fund_source_id' => ['sometimes', 'integer', 'exists:fund_sources,id'],
            'data.attributes.distribution_type_id' => ['sometimes', 'integer', 'exists:distribution_types,id'],
            'data.attributes.notes' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
