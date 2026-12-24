<?php

namespace App\Http\Requests\Api;

use App\Models\Occupation\Occupation;
use Illuminate\Validation\Validator;

/** Validasi payload JSON:API untuk membuat Mustahik. */
class StoreMustahikRequest extends JsonApiFormRequest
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
            'data.attributes.name' => ['required', 'string', 'max:255'],
            'data.attributes.ktp_address' => ['required', 'string'],
            'data.attributes.domicile_address' => ['required', 'string'],
            'data.attributes.country_id' => ['required', 'integer', 'exists:countries,id'],
            'data.attributes.province_id' => ['required', 'integer', 'exists:provinces,id'],
            'data.attributes.city_id' => ['required', 'integer', 'exists:cities,id'],
            'data.attributes.district_name' => ['required', 'string', 'max:255'],
            'data.attributes.village_name' => ['required', 'string', 'max:255'],
            'data.attributes.hamlet' => ['nullable', 'string', 'max:255'],
            'data.attributes.rt' => ['nullable', 'string', 'max:10'],
            'data.attributes.rw' => ['nullable', 'string', 'max:10'],
            'data.attributes.postal_code' => ['nullable', 'string', 'max:10'],
            'data.attributes.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'data.attributes.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'data.attributes.domicile_status' => ['required', 'in:tetap,sementara,mengungsi'],
            'data.attributes.outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'data.attributes.phone' => ['required', 'string', 'max:20'],

            'data.attributes.gender' => ['nullable', 'in:L,P'],
            'data.attributes.birth_place' => ['nullable', 'string', 'max:255'],
            'data.attributes.birth_date' => ['nullable', 'date'],
            'data.attributes.religion' => ['nullable', 'string', 'max:100'],
            'data.attributes.nik' => ['nullable', 'string', 'max:32'],
            'data.attributes.no_kk' => ['nullable', 'string', 'max:32'],
            'data.attributes.marital_status' => ['nullable', 'in:belum_menikah,menikah,cerai_hidup,cerai_mati'],
            'data.attributes.residency_status' => ['nullable', 'in:wni,wna'],

            'data.attributes.head_of_family_name' => ['nullable', 'string', 'max:255'],
            'data.attributes.relationship_to_head' => ['nullable', 'in:diri_sendiri,suami,istri,anak,orang_tua,lainnya'],
            'data.attributes.family_member_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.dependent_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.children_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.schooling_children_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.dropout_children_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.elderly_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.disabled_member_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.unemployed_member_count' => ['nullable', 'integer', 'min:0'],
            'data.attributes.orphan_status' => ['nullable', 'in:yatim,piatu,yatim_piatu,tidak'],

            'data.attributes.occupation_id' => ['nullable', 'integer', 'exists:occupations,id'],
            'data.attributes.secondary_occupation' => ['nullable', 'string', 'max:255'],
            'data.attributes.employment_status' => ['nullable', 'in:tetap,kontrak,harian,tidak_bekerja'],
            'data.attributes.workplace_name' => ['nullable', 'string', 'max:255'],
            'data.attributes.business_field_id' => ['nullable', 'integer', 'exists:business_fields,id'],
            'data.attributes.primary_income' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.additional_income' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.spouse_income' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.family_member_income' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.food_expense' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.education_expense' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.health_expense' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.housing_expense' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.transportation_expense' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.debt_amount' => ['nullable', 'numeric', 'min:0'],
            'data.attributes.debt_source' => ['nullable', 'string', 'max:255'],
            'data.attributes.productive_assets' => ['nullable', 'string'],
            'data.attributes.nonproductive_assets' => ['nullable', 'string'],
        ];
    }

    /** Aturan yang butuh data lain: bidang usaha wajib untuk pekerjaan pengusaha. */
    public function withValidator(Validator $validator): void
    {
        // BR-MHK-08: business_field_id wajib kalau occupation dipilih bertipe pengusaha.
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
