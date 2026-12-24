<?php

namespace App\Http\Requests\Api;

/** Validasi payload JSON:API untuk membuat SPP. */
class StoreProgramDisbursementRequest extends JsonApiFormRequest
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
            'data.attributes.campaign_id' => ['required', 'integer', 'exists:program_campaigns,id'],
            // Opsional: hanya dipakai jika user terdaftar di >1 unit, dan WAJIB salah satu
            // unit miliknya sendiri (divalidasi Service, BR-PRG-06).
            'data.attributes.organization_unit_id' => ['nullable', 'integer'],
            'data.attributes.activity_date' => ['required', 'date'],
            'data.attributes.asnaf_category_id' => ['required', 'integer', 'exists:asnaf_categories,id'],
            'data.attributes.mustahik_count' => ['required', 'integer', 'min:0'],
            'data.attributes.pm_count' => ['required', 'integer', 'min:0'],
            'data.attributes.requested_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'data.attributes.fund_source_id' => ['required', 'integer', 'exists:fund_sources,id'],
            'data.attributes.distribution_type_id' => ['required', 'integer', 'exists:distribution_types,id'],
            'data.attributes.notes' => ['nullable', 'string'],
            'data.attributes.status' => ['prohibited'],
            'data.attributes.disbursement_code' => ['prohibited'],
        ];
    }
}
