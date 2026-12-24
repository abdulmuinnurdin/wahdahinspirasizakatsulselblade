<?php

namespace App\Http\Requests\Api;

use App\Models\Occupation\Occupation;
use Illuminate\Validation\Validator;

/** Validasi payload JSON:API untuk mengubah Mustahik. */
class UpdateMustahikRequest extends JsonApiFormRequest
{
    protected function type(): string
    {
        return 'mustahiks';
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // BR-MHK-02/13: mustahik_code & status tidak bisa diubah lewat endpoint ini.
            'data.attributes.mustahik_code' => ['prohibited'],
            'data.attributes.status' => ['prohibited'],
            // BR-MHK-07: total_family_income read-only, selalu dihitung ulang server.
            'data.attributes.total_family_income' => ['prohibited'],

            'data.attributes.name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.ktp_address' => ['sometimes', 'string'],
            'data.attributes.domicile_address' => ['sometimes', 'string'],
            'data.attributes.country_id' => ['sometimes', 'integer', 'exists:countries,id'],
            'data.attributes.province_id' => ['sometimes', 'integer', 'exists:provinces,id'],
            'data.attributes.city_id' => ['sometimes', 'integer', 'exists:cities,id'],
            'data.attributes.district_name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.village_name' => ['sometimes', 'string', 'max:255'],
            'data.attributes.hamlet' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.rt' => ['sometimes', 'nullable', 'string', 'max:10'],
            'data.attributes.rw' => ['sometimes', 'nullable', 'string', 'max:10'],
            'data.attributes.postal_code' => ['sometimes', 'nullable', 'string', 'max:10'],
            'data.attributes.latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'data.attributes.longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'data.attributes.domicile_status' => ['sometimes', 'in:tetap,sementara,mengungsi'],
            'data.attributes.outlet_id' => ['sometimes', 'integer', 'exists:outlets,id'],
            'data.attributes.phone' => ['sometimes', 'string', 'max:20'],

            'data.attributes.gender' => ['sometimes', 'nullable', 'in:L,P'],
            'data.attributes.birth_place' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.birth_date' => ['sometimes', 'nullable', 'date'],
            'data.attributes.religion' => ['sometimes', 'nullable', 'string', 'max:100'],
            'data.attributes.nik' => ['sometimes', 'nullable', 'string', 'max:32'],
            'data.attributes.no_kk' => ['sometimes', 'nullable', 'string', 'max:32'],
            'data.attributes.marital_status' => ['sometimes', 'nullable', 'in:belum_menikah,menikah,cerai_hidup,cerai_mati'],
            'data.attributes.residency_status' => ['sometimes', 'nullable', 'in:wni,wna'],

            'data.attributes.head_of_family_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.relationship_to_head' => ['sometimes', 'nullable', 'in:diri_sendiri,suami,istri,anak,orang_tua,lainnya'],
            'data.attributes.family_member_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.dependent_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.children_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.schooling_children_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.dropout_children_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.elderly_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.disabled_member_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.unemployed_member_count' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'data.attributes.orphan_status' => ['sometimes', 'nullable', 'in:yatim,piatu,yatim_piatu,tidak'],

            'data.attributes.occupation_id' => ['sometimes', 'nullable', 'integer', 'exists:occupations,id'],
            'data.attributes.secondary_occupation' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.employment_status' => ['sometimes', 'nullable', 'in:tetap,kontrak,harian,tidak_bekerja'],
            'data.attributes.workplace_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.business_field_id' => ['sometimes', 'nullable', 'integer', 'exists:business_fields,id'],
            'data.attributes.primary_income' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.additional_income' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.spouse_income' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.family_member_income' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.food_expense' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.education_expense' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.health_expense' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.housing_expense' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.transportation_expense' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.debt_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'data.attributes.debt_source' => ['sometimes', 'nullable', 'string', 'max:255'],
            'data.attributes.productive_assets' => ['sometimes', 'nullable', 'string'],
            'data.attributes.nonproductive_assets' => ['sometimes', 'nullable', 'string'],
        ];
    }

    /** Aturan yang butuh data lain: bidang usaha wajib untuk pekerjaan pengusaha. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $occupationId = $this->input('data.attributes.occupation_id');
            $businessFieldId = $this->input('data.attributes.business_field_id');

            if ($occupationId && Occupation::query()->whereKey($occupationId)->where('is_entrepreneur', true)->exists() && ! $businessFieldId) {
                $validator->errors()->add(
                    'data.attributes.business_field_id',
                    __('errors.donatur.business_field_required'),
                );
            }
        });
    }
}
